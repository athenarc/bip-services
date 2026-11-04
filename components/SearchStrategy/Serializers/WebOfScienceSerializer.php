<?php

namespace app\components\SearchStrategy\Serializers;

use app\components\SearchStrategy\Nodes\AndNode;
use app\components\SearchStrategy\Nodes\GroupNode;
use app\components\SearchStrategy\Nodes\NotNode;
use app\components\SearchStrategy\Nodes\OrNode;
use app\components\SearchStrategy\Nodes\PhraseNode;
use app\components\SearchStrategy\Nodes\TermNode;
use app\models\SearchForm;

class WebOfScienceSerializer
{
    private static function hasFieldedNodes($node): bool
    {
        if ($node === null) {
            return false;
        }
        if ($node instanceof TermNode || $node instanceof PhraseNode) {
            return $node->field !== null;
        }
        if ($node instanceof NotNode) {
            return self::hasFieldedNodes($node->operand);
        }
        if ($node instanceof GroupNode) {
            return self::hasFieldedNodes($node->child);
        }
        if ($node instanceof AndNode || $node instanceof OrNode) {
            foreach ($node->children as $child) {
                if (self::hasFieldedNodes($child)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function wrapField(?string $field, string $expr, bool $inlineFieldWrapping): string
    {
        if (!$inlineFieldWrapping) {
            return $expr;
        }
        if ($field === 'title') {
            return "TI=({$expr})";
        }
        if ($field === 'abstract') {
            return "AB=({$expr})";
        }
        if ($field === 'authors') {
            return "AU=({$expr})";
        }
        if ($field === 'doi') {
            return "DO=({$expr})";
        }

        return "(TI=({$expr}) OR AB=({$expr}))";
    }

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
            'BIP! Finder searches titles and abstracts by default; because Web of Science has no combined title+abstract field tag, untagged terms are expanded into TI=(...) OR AB=(...).';
        $differences[] =
            'If you also wish to search Author Keywords and Keywords Plus in Web of Science, use TS=(...) (Topic search) instead.';

        $hasFielded = self::hasFieldedNodes($ast);
        if ($hasFielded) {
            $differences[] =
                'Field prefixes (title:, abstract:, authors:, doi:) were mapped to Web of Science field tags (TI=, AB=, AU=, DO=).';
        }

        $serializeNode = function ($node, ?string $parentType = null) use (&$serializeNode, &$differences, &$warnings, $hasFielded) {
            if ($node === null) {
                return '';
            }

            if ($node instanceof TermNode) {
                $val = $node->value;
                if ($node->field === 'doi') {
                    $cleanDoi = SearchForm::parseDoi($val) ?? $val;

                    return self::wrapField('doi', "\"{$cleanDoi}\"", $hasFielded);
                }
                if (strpos($val, '*') !== false) {
                    $parts = explode('*', $val);
                    if (strlen($parts[0] ?? '') < 3) {
                        $warnings[] =
                            "Web of Science requires at least 3 characters before wildcard '*' ('{$val}').";
                        $differences[] = "Short wildcard '{$val}' may be rejected in Web of Science.";
                    }
                }

                return self::wrapField($node->field, $val, $hasFielded);
            }

            if ($node instanceof PhraseNode) {
                if ($node->field === 'doi') {
                    $cleanDoi = SearchForm::parseDoi($node->value) ?? $node->value;

                    return self::wrapField('doi', "\"{$cleanDoi}\"", $hasFielded);
                }
                if ($node->slop !== null) {
                    $words = preg_split('/\s+/u', $node->value, -1, PREG_SPLIT_NO_EMPTY);
                    if (count($words) === 2) {
                        return self::wrapField($node->field, "({$words[0]} NEAR/{$node->slop} {$words[1]})", $hasFielded);
                    }
                }

                return self::wrapField($node->field, "\"{$node->value}\"", $hasFielded);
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
        if ($searchPart === '') {
            $query = '';
        } elseif ($hasFielded) {
            $query = "({$searchPart})";
        } else {
            $query = "(TI=({$searchPart}) OR AB=({$searchPart}))";
        }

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
            'differences' => array_values(array_unique($differences)),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }
}
