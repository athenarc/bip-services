<?php

namespace app\components\SearchStrategy\Nodes;

/**
 * Helpers for BIP! Finder Boolean search AST nodes.
 */
class Ast
{
    /**
     * Convert an AST node to a plain array (for JSON/API responses).
     *
     * @param TermNode|PhraseNode|NotNode|AndNode|OrNode|GroupNode|null $node
     * @return array|null
     */
    public static function toArray($node): ?array
    {
        if ($node === null) {
            return null;
        }

        if ($node instanceof TermNode) {
            return [
                'type' => $node->type,
                'value' => $node->value,
                'field' => $node->field,
            ];
        }

        if ($node instanceof PhraseNode) {
            return [
                'type' => $node->type,
                'value' => $node->value,
                'slop' => $node->slop,
                'field' => $node->field,
            ];
        }

        if ($node instanceof NotNode) {
            return [
                'type' => $node->type,
                'operand' => self::toArray($node->operand),
            ];
        }

        if ($node instanceof AndNode) {
            return [
                'type' => $node->type,
                'children' => array_map([self::class, 'toArray'], $node->children),
                'isImplicit' => $node->isImplicit,
            ];
        }

        if ($node instanceof OrNode) {
            return [
                'type' => $node->type,
                'children' => array_map([self::class, 'toArray'], $node->children),
            ];
        }

        if ($node instanceof GroupNode) {
            return [
                'type' => $node->type,
                'child' => self::toArray($node->child),
            ];
        }

        return null;
    }
}
