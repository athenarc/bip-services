<?php

namespace app\components\SearchStrategy\Serializers;

use app\components\SearchStrategy\Nodes\AndNode;
use app\components\SearchStrategy\Nodes\GroupNode;
use app\components\SearchStrategy\Nodes\NotNode;
use app\components\SearchStrategy\Nodes\OrNode;
use app\components\SearchStrategy\Nodes\PhraseNode;
use app\components\SearchStrategy\Nodes\TermNode;

class OpenAlexSerializer
{
    /**
     * @param TermNode|PhraseNode|NotNode|AndNode|OrNode|GroupNode|null $ast
     * @param array $context
     * @return array{query: string, differences: string[], warnings: string[]}
     */
    public static function serialize($ast, array $context = []): array
    {
        $differences = [];
        $warnings = [];

        $differences[] =
            'BIP! Finder searches title and abstract by default (authors/doi require field prefixes); OpenAlex searches title and abstract (with ... in the title or abstract).';

        $serializeSearchNode = function ($node, ?string $parentType = null) use (&$serializeSearchNode, &$differences, &$warnings) {
            if ($node === null) {
                return '';
            }

            if ($node instanceof TermNode) {
                $val = $node->value;

                if (strpos($val, '*') !== false) {
                    $parts = explode('*', $val);
                    $prefix = $parts[0] ?? '';
                    if ($prefix === '') {
                        $warnings[] = "OpenAlex rejects leading wildcards ('{$val}').";
                        $differences[] = "Leading wildcard in '{$val}' is not allowed in OpenAlex OQL.";
                    } elseif (strlen($prefix) < 3) {
                        $warnings[] =
                            "OpenAlex requires at least 3 letters before '*' ('{$val}'). This wildcard will be rejected.";
                        $differences[] = "Wildcard '{$val}' has fewer than 3 leading letters and is invalid in OpenAlex.";
                    }
                }

                return $val;
            }

            if ($node instanceof PhraseNode) {
                $differences[] = "In OpenAlex OQL, exact quoted phrase \"{$node->value}\" runs unstemmed.";

                return "\"{$node->value}\"";
            }

            if ($node instanceof NotNode) {
                $inner = $serializeSearchNode($node->operand, 'NOT');

                return "NOT {$inner}";
            }

            if ($node instanceof AndNode) {
                $parts = [];
                foreach ($node->children as $child) {
                    $parts[] = $serializeSearchNode($child, 'AND');
                }
                $joined = implode(' AND ', $parts);

                return ($parentType !== null && $parentType !== 'AND') ? "({$joined})" : $joined;
            }

            if ($node instanceof OrNode) {
                $parts = [];
                foreach ($node->children as $child) {
                    $parts[] = $serializeSearchNode($child, 'OR');
                }
                $joined = implode(' OR ', $parts);

                return ($parentType !== null && $parentType !== 'OR') ? "({$joined})" : $joined;
            }

            if ($node instanceof GroupNode) {
                return '(' . $serializeSearchNode($node->child) . ')';
            }

            return '';
        };

        $searchPart = $serializeSearchNode($ast);

        $oql = 'get works';

        if (!empty($context['is_oa']) && is_array($context['is_oa']) && count($context['is_oa']) === 1) {
            $oaValue = strtolower(trim((string) $context['is_oa'][0]));
            if ($oaValue === '1' || $oaValue === 'open access') {
                $oql = 'get open access works';
                $differences[] = 'Open Access filter mapped to OpenAlex OQL "open access works".';
            }
        }

        if (!empty($context['start_year']) && !empty($context['end_year'])) {
            if ($context['start_year'] === $context['end_year']) {
                $oql .= " from {$context['start_year']}";
            } else {
                $oql .= " from {$context['start_year']}\u{2013}{$context['end_year']}";
            }
            $differences[] = 'Year range mapped to OpenAlex time phrase.';
        } elseif (!empty($context['start_year'])) {
            $oql .= " since {$context['start_year']}";
            $differences[] = "Start year mapped to OpenAlex 'since {$context['start_year']}'.";
        } elseif (!empty($context['end_year'])) {
            $oql .= " through {$context['end_year']}";
            $differences[] = "End year mapped to OpenAlex 'through {$context['end_year']}'.";
        }

        if ($searchPart !== '') {
            $oql .= " with ({$searchPart}) in the title or abstract";
        }

        if (!empty($context['type']) && is_array($context['type']) && count($context['type']) > 0) {
            $types = array_map(static function ($t) {
                return strtolower(trim((string) $t));
            }, $context['type']);
            if (count($types) === 1 && ($types[0] === '0' || $types[0] === 'publication')) {
                $oql .= ' where type is [article](article)';
                $differences[] = 'Publication type mapped to OpenAlex article type.';
            }
        }

        if (!empty($context['hasUnparenthesizedMixedBool'])) {
            $warnings[] =
                'Your BIP! query mixed AND and OR without parentheses. In OQL, explicit parentheses were added.';
            $differences[] =
                'In OQL, AND binds tighter than OR. Explicit parentheses were written to guarantee exact grouping.';
        }

        if (!empty($context['hasImpactFilter']) || !empty($context['hasSpaceAnnotations'])) {
            $differences[] =
                'BIP! citation impact indicator tiers and community space annotations are unique to BIP! Finder and omitted from OQL.';
        }

        return [
            'query' => $oql,
            'differences' => $differences,
            'warnings' => $warnings,
        ];
    }
}
