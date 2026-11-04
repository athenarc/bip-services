<?php

namespace app\components\SearchStrategy;

class Tokenizer
{
    public const LPAREN = 'LPAREN';
    public const RPAREN = 'RPAREN';
    public const AND = 'AND';
    public const OR = 'OR';
    public const NOT = 'NOT';
    public const PHRASE = 'PHRASE';
    public const TERM = 'TERM';
    public const EOF = 'EOF';

    private const SUPPORTED_FIELDS = ['title', 'abstract', 'authors', 'doi'];

    /** @var string */
    private $input;

    /** @var int */
    private $pos = 0;

    /** @var int */
    private $length;

    public function __construct(?string $input)
    {
        $this->input = trim($input ?? '');
        $this->length = strlen($this->input);
    }

    private function peek(): ?string
    {
        return $this->pos < $this->length ? $this->input[$this->pos] : null;
    }

    private function getChar(): ?string
    {
        return $this->pos < $this->length ? $this->input[$this->pos++] : null;
    }

    private function skipWhitespace(): bool
    {
        $skipped = false;
        while ($this->pos < $this->length && preg_match('/\s/u', $this->input[$this->pos])) {
            $this->pos++;
            $skipped = true;
        }

        return $skipped;
    }

    /**
     * Read a double-quoted phrase (assuming opening '"' is next char) and optional ~N slop.
     *
     * @return array{type: string, value: string, slop: int|null, field: string|null, hadLeadingSpace: bool}
     */
    private function readPhrase(?string $field, bool $hadLeadingSpace): array
    {
        $this->getChar(); // consume opening '"'
        $phrase = '';
        while ($this->pos < $this->length) {
            $c = $this->getChar();
            if ($c === '"') {
                break;
            }
            if ($c === '\\' && $this->pos < $this->length) {
                $phrase .= $this->getChar();
            } else {
                $phrase .= $c;
            }
        }

        $slop = null;
        if ($this->peek() === '~') {
            $savePos = $this->pos;
            $this->getChar();
            $slopStr = '';
            while ($this->pos < $this->length && preg_match('/\d/u', $this->input[$this->pos])) {
                $slopStr .= $this->getChar();
            }
            if (strlen($slopStr) > 0) {
                $slop = (int) $slopStr;
            } else {
                $this->pos = $savePos;
            }
        }

        return [
            'type' => self::PHRASE,
            'value' => $phrase,
            'slop' => $slop,
            'field' => $field,
            'hadLeadingSpace' => $hadLeadingSpace,
        ];
    }

    /**
     * @return array{type: string, value: string, slop?: int|null, field?: string|null, hadLeadingSpace: bool}
     */
    public function nextToken(): array
    {
        $hadLeadingSpace = $this->skipWhitespace();

        if ($this->pos >= $this->length) {
            return [
                'type' => self::EOF,
                'value' => '',
                'hadLeadingSpace' => $hadLeadingSpace,
            ];
        }

        $ch = $this->peek();

        if ($ch === '(') {
            $this->getChar();

            return [
                'type' => self::LPAREN,
                'value' => '(',
                'hadLeadingSpace' => $hadLeadingSpace,
            ];
        }

        if ($ch === ')') {
            $this->getChar();

            return [
                'type' => self::RPAREN,
                'value' => ')',
                'hadLeadingSpace' => $hadLeadingSpace,
            ];
        }

        if ($ch === '"') {
            return $this->readPhrase(null, $hadLeadingSpace);
        }

        if (($ch === '-' || $ch === '!')
            && $this->pos + 1 < $this->length
            && !preg_match('/\s/u', $this->input[$this->pos + 1])
        ) {
            $this->getChar();

            return [
                'type' => self::NOT,
                'value' => 'NOT',
                'hadLeadingSpace' => $hadLeadingSpace,
            ];
        }

        $word = '';
        while ($this->pos < $this->length) {
            $c = $this->peek();
            if (preg_match('/\s/u', $c) || $c === '(' || $c === ')' || $c === '"') {
                break;
            }
            $word .= $this->getChar();
        }

        if ($word === 'AND') {
            return [
                'type' => self::AND,
                'value' => 'AND',
                'hadLeadingSpace' => $hadLeadingSpace,
            ];
        }
        if ($word === 'OR') {
            return [
                'type' => self::OR,
                'value' => 'OR',
                'hadLeadingSpace' => $hadLeadingSpace,
            ];
        }
        if ($word === 'NOT') {
            return [
                'type' => self::NOT,
                'value' => 'NOT',
                'hadLeadingSpace' => $hadLeadingSpace,
            ];
        }

        // Handle fielded phrase, e.g. authors:"Thanasis Vergoulis" or title:"machine learning"~3
        if (substr($word, -1) === ':' && $this->peek() === '"') {
            $possibleField = strtolower(substr($word, 0, -1));
            if (in_array($possibleField, self::SUPPORTED_FIELDS, true)) {
                return $this->readPhrase($possibleField, $hadLeadingSpace);
            }
        }

        $field = null;
        $colonIndex = strpos($word, ':');
        if ($colonIndex !== false && $colonIndex > 0 && $colonIndex < strlen($word) - 1) {
            $possibleField = strtolower(substr($word, 0, $colonIndex));
            if (in_array($possibleField, self::SUPPORTED_FIELDS, true)) {
                $field = $possibleField;
                $word = substr($word, $colonIndex + 1);
            }
        }

        return [
            'type' => self::TERM,
            'value' => $word,
            'field' => $field,
            'hadLeadingSpace' => $hadLeadingSpace,
        ];
    }
}
