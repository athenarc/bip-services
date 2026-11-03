<?php

namespace app\components\SearchStrategy;

use app\components\SearchStrategy\Nodes\AndNode;
use app\components\SearchStrategy\Nodes\GroupNode;
use app\components\SearchStrategy\Nodes\NotNode;
use app\components\SearchStrategy\Nodes\OrNode;
use app\components\SearchStrategy\Nodes\PhraseNode;
use app\components\SearchStrategy\Nodes\TermNode;

class QueryInspector
{
    /**
     * @param TermNode|PhraseNode|NotNode|AndNode|OrNode|GroupNode|null $ast
     * @return array{terms: string[], phrases: string[], wildcards: string[], hasNot: bool}
     */
    public static function inspect($ast): array
    {
        $terms = [];
        $phrases = [];
        $wildcards = [];
        $hasNot = false;

        $traverse = function ($node) use (&$traverse, &$terms, &$phrases, &$wildcards, &$hasNot) {
            if ($node === null) {
                return;
            }

            if ($node instanceof TermNode) {
                $terms[] = $node->value;
                if (strpos($node->value, '*') !== false || strpos($node->value, '?') !== false) {
                    $wildcards[] = $node->value;
                }
            } elseif ($node instanceof PhraseNode) {
                $phrases[] = $node->value;
                if (strpos($node->value, '*') !== false || strpos($node->value, '?') !== false) {
                    $wildcards[] = $node->value;
                }
            } elseif ($node instanceof NotNode) {
                $hasNot = true;
                $traverse($node->operand);
            } elseif ($node instanceof GroupNode) {
                $traverse($node->child);
            } elseif ($node instanceof AndNode || $node instanceof OrNode) {
                foreach ($node->children as $child) {
                    $traverse($child);
                }
            }
        };

        $traverse($ast);

        return [
            'terms' => $terms,
            'phrases' => $phrases,
            'wildcards' => $wildcards,
            'hasNot' => $hasNot,
        ];
    }
}
