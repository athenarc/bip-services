<?php

namespace app\components\SearchStrategy\Serializers;

use app\components\SearchStrategy\Nodes\AndNode;
use app\components\SearchStrategy\Nodes\GroupNode;
use app\components\SearchStrategy\Nodes\NotNode;
use app\components\SearchStrategy\Nodes\OrNode;
use app\components\SearchStrategy\Nodes\PhraseNode;
use app\components\SearchStrategy\Nodes\TermNode;
use app\models\SearchForm;

class PubMedSerializer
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
            'Both BIP! Finder and PubMed [tiab] search titles and abstracts by default (authors/doi require field prefixes in BIP! Finder); however, BIP! Finder applies English stemming to untagged terms, whereas field-tagged terms in PubMed ([tiab], [ti]) disable automatic term mapping/stemming and [tiab] also includes author-supplied keywords.';

        $serializeNode = function ($node, ?string $parentType = null) use (&$serializeNode, &$differences, &$warnings) {
            if ($node === null) {
                return '';
            }

            if ($node instanceof TermNode) {
                $val = $node->value;

                if (strpos($val, '*') !== false) {
                    $parts = explode('*', $val);
                    $prefix = $parts[0] ?? '';
                    if ($prefix === '') {
                        $warnings[] = "PubMed does not support leading wildcards ('{$val}').";
                        $differences[] = "Leading wildcard in '{$val}' is not supported by PubMed.";
                    } elseif (strlen($prefix) < 4) {
                        $warnings[] =
                            "PubMed requires at least 4 characters before '*' ('{$val}'). This truncation may fail or be treated literally in PubMed.";
                        $differences[] = "Short truncation '{$val}' (< 4 letters) may be rejected by PubMed.";
                    }
                }

                if (strpos($val, '?') !== false) {
                    $warnings[] = "Single-character '?' wildcards ('{$val}') are not supported in BIP! Finder or PubMed.";
                    $differences[] = "Wildcard '?' in '{$val}' is not supported in PubMed.";
                }

                if ($node->field === 'title') {
                    $differences[] = "Field prefix 'title:' mapped to PubMed Title [ti].";

                    return $val . '[ti]';
                }
                if ($node->field === 'abstract') {
                    $differences[] = "PubMed has no abstract-only field tag; 'abstract:' terms were mapped to [tiab] (Title/Abstract).";

                    return $val . '[tiab]';
                }
                if ($node->field === 'authors') {
                    $differences[] = "Field prefix 'authors:' mapped to PubMed Author [au].";

                    return $val . '[au]';
                }
                if ($node->field === 'doi') {
                    $cleanDoi = SearchForm::parseDoi($val) ?? $val;
                    $differences[] = "Field prefix 'doi:' mapped to PubMed [doi].";

                    return "\"{$cleanDoi}\"[doi]";
                }

                return $val . '[tiab]';
            }

            if ($node instanceof PhraseNode) {
                if ($node->field === 'authors') {
                    $differences[] = "Field prefix 'authors:' mapped to PubMed Author [au].";
                    if ($node->slop !== null) {
                        $warnings[] = "PubMed proximity search is not supported on Author [au]; '~{$node->slop}' was omitted.";
                    }

                    return "\"{$node->value}\"[au]";
                }
                if ($node->field === 'doi') {
                    $cleanDoi = SearchForm::parseDoi($node->value) ?? $node->value;
                    $differences[] = "Field prefix 'doi:' mapped to PubMed [doi].";

                    return "\"{$cleanDoi}\"[doi]";
                }

                if ($node->field === 'title') {
                    $differences[] = "Field prefix 'title:' mapped to PubMed Title [ti].";
                    if ($node->slop !== null) {
                        $differences[] = "Proximity operator ~{$node->slop} translated to PubMed proximity syntax.";

                        return "\"{$node->value}\"[ti:~{$node->slop}]";
                    }

                    return "\"{$node->value}\"[ti]";
                }

                if ($node->field === 'abstract') {
                    $differences[] = "PubMed has no abstract-only field tag; 'abstract:' phrases were mapped to [tiab] (Title/Abstract).";
                }

                if ($node->slop !== null) {
                    $differences[] = "Proximity operator ~{$node->slop} translated to PubMed proximity syntax.";

                    return "\"{$node->value}\"[tiab:~{$node->slop}]";
                }

                return "\"{$node->value}\"[tiab]";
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

        $query = $serializeNode($ast);
        if ($ast instanceof AndNode || $ast instanceof OrNode) {
            $query = "({$query})";
        }

        if (!empty($context['start_year']) || !empty($context['end_year'])) {
            $start = !empty($context['start_year']) ? $context['start_year'] : 1800;
            $end = !empty($context['end_year']) ? $context['end_year'] : (int) date('Y');
            $query .= " AND {$start}:{$end}[dp]";
            $differences[] = "Publication year filter mapped to PubMed Date of Publication [dp] range ({$start}:{$end}).";
        }

        if (!empty($context['hasUnparenthesizedMixedBool'])) {
            $warnings[] =
                'Your BIP! query mixed AND and OR without parentheses. Explicit parentheses were added per standard precedence.';
            $differences[] =
                'PubMed parses mixed operators strictly left-to-right when unparenthesized. Explicit grouping parentheses were enforced.';
        }

        if (!empty($context['hasImpactFilter']) || !empty($context['hasSpaceAnnotations'])) {
            $differences[] =
                'BIP! impact indicator thresholds and community annotations have no equivalent in PubMed and were omitted.';
        }

        return [
            'query' => $query,
            'differences' => array_values(array_unique($differences)),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }
}
