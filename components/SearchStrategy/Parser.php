<?php

namespace app\components\SearchStrategy;

use app\components\SearchStrategy\Nodes\AndNode;
use app\components\SearchStrategy\Nodes\GroupNode;
use app\components\SearchStrategy\Nodes\NotNode;
use app\components\SearchStrategy\Nodes\OrNode;
use app\components\SearchStrategy\Nodes\PhraseNode;
use app\components\SearchStrategy\Nodes\TermNode;

class Parser
{
    /** @var Tokenizer */
    private $tokenizer;

    /** @var array */
    private $currentToken;

    /** @var bool */
    public $hasUnparenthesizedMixedBool = false;

    public function __construct(string $input)
    {
        $this->tokenizer = new Tokenizer($input);
        $this->currentToken = $this->tokenizer->nextToken();
    }

    private function eat(string $expectedType): array
    {
        if ($this->currentToken['type'] === $expectedType) {
            $token = $this->currentToken;
            $this->currentToken = $this->tokenizer->nextToken();

            return $token;
        }

        throw new \RuntimeException(
            'Unexpected token ' . $this->currentToken['type'] . ', expected ' . $expectedType
        );
    }

    /**
     * @return TermNode|PhraseNode|NotNode|AndNode|OrNode|GroupNode|null
     */
    public function parse()
    {
        if ($this->currentToken['type'] === Tokenizer::EOF) {
            return null;
        }

        return $this->parseOr();
    }

    /**
     * @return TermNode|PhraseNode|NotNode|AndNode|OrNode|GroupNode
     */
    private function parseOr()
    {
        $left = $this->parseAnd();

        $orChildren = [$left];
        $sawOr = false;

        while ($this->currentToken['type'] === Tokenizer::OR) {
            $sawOr = true;
            $this->eat(Tokenizer::OR);
            $orChildren[] = $this->parseAnd();
        }

        if ($sawOr) {
            foreach ($orChildren as $child) {
                if ($child instanceof AndNode) {
                    $this->hasUnparenthesizedMixedBool = true;
                }
            }

            return new OrNode($orChildren);
        }

        return $left;
    }

    /**
     * @return TermNode|PhraseNode|NotNode|AndNode|OrNode|GroupNode
     */
    private function parseAnd()
    {
        $left = $this->parseUnary();
        $andChildren = [$left];
        $sawExplicitAnd = false;

        while (
            $this->currentToken['type'] === Tokenizer::AND
            || (
                $this->currentToken['type'] !== Tokenizer::OR
                && $this->currentToken['type'] !== Tokenizer::RPAREN
                && $this->currentToken['type'] !== Tokenizer::EOF
            )
        ) {
            if ($this->currentToken['type'] === Tokenizer::AND) {
                $sawExplicitAnd = true;
                $this->eat(Tokenizer::AND);
            }

            $andChildren[] = $this->parseUnary();
        }

        if (count($andChildren) > 1) {
            return new AndNode($andChildren, !$sawExplicitAnd);
        }

        return $left;
    }

    /**
     * @return TermNode|PhraseNode|NotNode|AndNode|OrNode|GroupNode
     */
    private function parseUnary()
    {
        if ($this->currentToken['type'] === Tokenizer::NOT) {
            $this->eat(Tokenizer::NOT);

            return new NotNode($this->parsePrimary());
        }

        return $this->parsePrimary();
    }

    /**
     * @return TermNode|PhraseNode|NotNode|AndNode|OrNode|GroupNode
     */
    private function parsePrimary()
    {
        $token = $this->currentToken;

        if ($token['type'] === Tokenizer::LPAREN) {
            $this->eat(Tokenizer::LPAREN);
            $inner = $this->parseOr();
            if ($this->currentToken['type'] === Tokenizer::RPAREN) {
                $this->eat(Tokenizer::RPAREN);
            }

            return new GroupNode($inner);
        }

        if ($token['type'] === Tokenizer::PHRASE) {
            $this->eat(Tokenizer::PHRASE);
            $field = $token['field'] ?? null;

            return new PhraseNode($token['value'], $token['slop'] ?? null, $field);
        }

        if ($token['type'] === Tokenizer::TERM) {
            $this->eat(Tokenizer::TERM);

            return new TermNode($token['value'], $token['field'] ?? null);
        }

        $fallbackValue = $token['value'] ?? '';
        $this->currentToken = $this->tokenizer->nextToken();

        return new TermNode($fallbackValue);
    }
}
