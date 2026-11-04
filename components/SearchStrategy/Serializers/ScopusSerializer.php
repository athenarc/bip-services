<?php

namespace app\components\SearchStrategy\Serializers;

use app\components\SearchStrategy\Nodes\AndNode;
use app\components\SearchStrategy\Nodes\GroupNode;
use app\components\SearchStrategy\Nodes\NotNode;
use app\components\SearchStrategy\Nodes\OrNode;
use app\components\SearchStrategy\Nodes\PhraseNode;
use app\components\SearchStrategy\Nodes\TermNode;
use app\models\SearchForm;

class ScopusSerializer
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
            return "TITLE({$expr})";
        }
        if ($field === 'abstract') {
            return "ABS({$expr})";
        }
        if ($field === 'authors') {
            return "AUTH({$expr})";
        }
        if ($field === 'doi') {
            return "DOI({$expr})";
        }

        return "TITLE-ABS({$expr})";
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
            'Both BIP! Finder and Scopus TITLE-ABS search titles and abstracts by default (authors/doi require field prefixes in BIP! Finder; use TITLE-ABS-KEY in Scopus if you also wish to include author and indexed keywords).';
        $differences[] =
            'In Scopus, double quotes "..." also match plurals and spelling variants (loose phrase). Use curly braces {...} in Scopus if strict verbatim matching is required.';

        $hasFielded = self::hasFieldedNodes($ast);
        if ($hasFielded) {
            $differences[] =
                'Field prefixes (title:, abstract:, authors:, doi:) were mapped to Scopus field codes (TITLE, ABS, AUTH, DOI), with untagged terms in TITLE-ABS.';
        }

        $serializeNode = function ($node, ?string $parentType = null) use (&$serializeNode, $hasFielded) {
            if ($node === null) {
                return '';
            }

            if ($node instanceof TermNode) {
                $val = $node->value;
                if ($node->field === 'doi') {
                    $cleanDoi = SearchForm::parseDoi($val) ?? $val;

                    return self::wrapField('doi', "\"{$cleanDoi}\"", $hasFielded);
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
                        return self::wrapField($node->field, "({$words[0]} W/{$node->slop} {$words[1]})", $hasFielded);
                    }
                }

                return self::wrapField($node->field, "\"{$node->value}\"", $hasFielded);
            }

            if ($node instanceof NotNode) {
                $inner = $serializeNode($node->operand, 'NOT');

                return "AND NOT {$inner}";
            }

            if ($node instanceof AndNode) {
                $joined = '';
                foreach ($node->children as $idx => $child) {
                    $part = $serializeNode($child, 'AND');
                    if ($idx === 0) {
                        $joined = $part;
                    } elseif ($child instanceof NotNode) {
                        $joined .= ' ' . $part;
                    } else {
                        $joined .= ' AND ' . $part;
                    }
                }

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
            $query = "TITLE-ABS(({$searchPart}))";
        }

        if (!empty($context['start_year']) && !empty($context['end_year'])) {
            if ($context['start_year'] === $context['end_year']) {
                $query .= " AND PUBYEAR = {$context['start_year']}";
            } else {
                $query .= ' AND PUBYEAR > ' . ($context['start_year'] - 1) . ' AND PUBYEAR < ' . ($context['end_year'] + 1);
            }
            $differences[] = 'Publication years mapped to Scopus PUBYEAR conditions.';
        } elseif (!empty($context['start_year'])) {
            $query .= ' AND PUBYEAR > ' . ($context['start_year'] - 1);
            $differences[] = 'Start year mapped to PUBYEAR > ' . ($context['start_year'] - 1) . '.';
        } elseif (!empty($context['end_year'])) {
            $query .= ' AND PUBYEAR < ' . ($context['end_year'] + 1);
            $differences[] = 'End year mapped to PUBYEAR < ' . ($context['end_year'] + 1) . '.';
        }

        if (!empty($context['hasUnparenthesizedMixedBool'])) {
            $warnings[] = 'Your BIP! query mixed AND and OR without parentheses.';
            $differences[] =
                'Scopus groups OR first, and AND NOT last. Explicit parentheses have been added to prevent unexpected precedence.';
        }

        if (!empty($context['hasImpactFilter']) || !empty($context['hasSpaceAnnotations'])) {
            $differences[] = 'BIP! impact indicator tiers have no equivalent in Scopus and were omitted.';
        }

        return [
            'query' => $query,
            'differences' => array_values(array_unique($differences)),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }
}
