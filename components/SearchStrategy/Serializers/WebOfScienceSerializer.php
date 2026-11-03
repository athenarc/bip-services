<?php

namespace app\components\SearchStrategy\Serializers;

use app\components\SearchStrategy\Nodes\AndNode;
use app\components\SearchStrategy\Nodes\GroupNode;
use app\components\SearchStrategy\Nodes\NotNode;
use app\components\SearchStrategy\Nodes\OrNode;
use app\components\SearchStrategy\Nodes\PhraseNode;
use app\components\SearchStrategy\Nodes\TermNode;

class WebOfScienceSerializer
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
            'Web of Science has no combined title+abstract field; the search is expanded into TI=(...) OR AB=(...).';
        $differences[] =
            'If you also wish to search Author Keywords and Keywords Plus, use TS=(...) (Topic search) instead.';

        $serializeNode = function ($node, ?string $parentType = null) use (&$serializeNode, &$differences, &$warnings) {
            if ($node === null) {
                return '';
            }

            if ($node instanceof TermNode) {
                $val = $node->value;
                if (strpos($val, '*') !== false) {
                    $parts = explode('*', $val);
                    if (strlen($parts[0] ?? '') < 3) {
                        $warnings[] =
                            "Web of Science requires at least 3 characters before wildcard '*' ('{$val}').";
                        $differences[] = "Short wildcard '{$val}' may be rejected in Web of Science.";
                    }
                }

                return $val;
            }

            if ($node instanceof PhraseNode) {
                if ($node->slop !== null) {
                    $words = preg_split('/\s+/u', $node->value, -1, PREG_SPLIT_NO_EMPTY);
                    if (count($words) === 2) {
                        return "({$words[0]} NEAR/{$node->slop} {$words[1]})";
                    }
                }

                return "\"{$node->value}\"";
            }

            if ($node instanceof NotNode) {
                $inner = $serializeNode($node->operand, 'NOT');

                return "NOT {$inner}";
            }

            if ($node instanceof AndNode) {
                $parts = [];
                foreach ($node->children as $child) {
                    $parts[] = $serializeNode($child, 'AND');
                }
                $joined = implode(' AND ', $parts);

                return ($parentType !== null && $parentType !== 'AND') ? "({$joined})" : $joined;
            }

            if ($node instanceof OrNode) {
                $parts = [];
                foreach ($node->children as $child) {
                    $parts[] = $serializeNode($child, 'OR');
                }
                $joined = implode(' OR ', $parts);

                return ($parentType !== null && $parentType !== 'OR') ? "({$joined})" : $joined;
            }

            if ($node instanceof GroupNode) {
                return '(' . $serializeNode($node->child) . ')';
            }

            return '';
        };

        $searchPart = $serializeNode($ast);
        $query = "(TI=({$searchPart}) OR AB=({$searchPart}))";

        if (!empty($context['start_year']) && !empty($context['end_year'])) {
            if ($context['start_year'] === $context['end_year']) {
                $query .= " AND PY={$context['start_year']}";
            } else {
                $query .= " AND PY={$context['start_year']}-{$context['end_year']}";
            }
            $differences[] = 'Year range mapped to Web of Science PY=YYYY-YYYY.';
        } elseif (!empty($context['start_year'])) {
            $query .= " AND PY>={$context['start_year']}";
            $differences[] = "Start year mapped to PY>={$context['start_year']}.";
        } elseif (!empty($context['end_year'])) {
            $query .= " AND PY<={$context['end_year']}";
            $differences[] = "End year mapped to PY<={$context['end_year']}.";
        }

        if (!empty($context['hasUnparenthesizedMixedBool'])) {
            $warnings[] = 'Your BIP! query mixed AND and OR without parentheses.';
            $differences[] =
                'Web of Science evaluates NOT before AND before OR. Explicit parentheses have been preserved.';
        }

        if (!empty($context['hasImpactFilter']) || !empty($context['hasSpaceAnnotations'])) {
            $differences[] = 'BIP! impact indicator tiers have no equivalent in Web of Science and were omitted.';
        }

        return [
            'query' => $query,
            'differences' => $differences,
            'warnings' => $warnings,
        ];
    }
}
