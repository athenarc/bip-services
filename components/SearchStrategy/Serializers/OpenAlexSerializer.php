<?php

namespace app\components\SearchStrategy\Serializers;

use app\components\SearchStrategy\Nodes\AndNode;
use app\components\SearchStrategy\Nodes\GroupNode;
use app\components\SearchStrategy\Nodes\NotNode;
use app\components\SearchStrategy\Nodes\OrNode;
use app\components\SearchStrategy\Nodes\PhraseNode;
use app\components\SearchStrategy\Nodes\TermNode;
use app\models\SearchForm;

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
        $doiFilters = [];

        $differences[] =
            'Both BIP! Finder and OpenAlex OQL search titles and abstracts by default (authors/doi require field prefixes in BIP! Finder); however, OpenAlex OQL requires uppercase Boolean operators (AND, OR, NOT) and does not support proximity (~N) operators.';

        $serializeSearchNode = function ($node, ?string $parentType = null) use (&$serializeSearchNode, &$differences, &$warnings, &$doiFilters) {
            if ($node === null) {
                return '';
            }

            if ($node instanceof TermNode) {
                $val = $node->value;

                if ($node->field === 'doi') {
                    $cleanDoi = SearchForm::parseDoi($val) ?? $val;
                    if ($parentType === null || $parentType === 'AND') {
                        $doiFilters[] = $cleanDoi;
                        $differences[] = "Field prefix 'doi:' mapped to OpenAlex 'where doi is ...' clause.";
                    } else {
                        $warnings[] = "OpenAlex OQL cannot embed 'doi:{$cleanDoi}' inside OR/NOT title-abstract clauses; it was omitted from the text clause.";
                        $differences[] = "Field prefix 'doi:' inside OR/NOT could not be expressed in OpenAlex OQL.";
                    }

                    return '';
                }

                if ($node->field === 'authors') {
                    $warnings[] =
                        "OpenAlex OQL cannot filter by author name ('{$val}') inside 'with (...) in the title or abstract'. Please add an author entity filter in OpenAlex.";
                    $differences[] =
                        "Fielded author clauses (authors:) were omitted from the title/abstract text clause because OpenAlex requires entity-based author filtering.";

                    return '';
                }

                if ($node->field === 'title' || $node->field === 'abstract') {
                    $differences[] =
                        "OpenAlex OQL 'with (...) in the title or abstract' searches both fields together; '{$node->field}:' restrictions are broadened to title or abstract.";
                }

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
                if ($node->field === 'doi') {
                    $cleanDoi = SearchForm::parseDoi($node->value) ?? $node->value;
                    if ($parentType === null || $parentType === 'AND') {
                        $doiFilters[] = $cleanDoi;
                        $differences[] = "Field prefix 'doi:' mapped to OpenAlex 'where doi is ...' clause.";
                    } else {
                        $warnings[] = "OpenAlex OQL cannot embed 'doi:\"{$cleanDoi}\"' inside OR/NOT title-abstract clauses; it was omitted from the text clause.";
                        $differences[] = "Field prefix 'doi:' inside OR/NOT could not be expressed in OpenAlex OQL.";
                    }

                    return '';
                }

                if ($node->field === 'authors') {
                    $warnings[] =
                        "OpenAlex OQL cannot filter by author name (\"{$node->value}\") inside 'with (...) in the title or abstract'. Please add an author entity filter in OpenAlex.";
                    $differences[] =
                        "Fielded author clauses (authors:) were omitted from the title/abstract text clause because OpenAlex requires entity-based author filtering.";

                    return '';
                }

                if ($node->field === 'title' || $node->field === 'abstract') {
                    $differences[] =
                        "OpenAlex OQL 'with (...) in the title or abstract' searches both fields together; '{$node->field}:' restrictions are broadened to title or abstract.";
                }

                if ($node->slop !== null) {
                    $differences[] = "OpenAlex OQL does not support proximity operator ~{$node->slop}; converted to exact phrase \"{$node->value}\".";
                } else {
                    $differences[] = "In OpenAlex OQL, exact quoted phrase \"{$node->value}\" runs unstemmed.";
                }

                return "\"{$node->value}\"";
            }

            if ($node instanceof NotNode) {
                $inner = $serializeSearchNode($node->operand, 'NOT');
                if ($inner === '') {
                    return '';
                }

                return "NOT {$inner}";
            }

            if ($node instanceof AndNode) {
                $parts = [];
                foreach ($node->children as $child) {
                    $serialized = $serializeSearchNode($child, 'AND');
                    if ($serialized !== '') {
                        $parts[] = $serialized;
                    }
                }
                if (count($parts) === 0) {
                    return '';
                }
                if (count($parts) === 1) {
                    return $parts[0];
                }
                $joined = implode(' AND ', $parts);

                return ($parentType !== null && $parentType !== 'AND') ? "({$joined})" : $joined;
            }

            if ($node instanceof OrNode) {
                $parts = [];
                foreach ($node->children as $child) {
                    $serialized = $serializeSearchNode($child, 'OR');
                    if ($serialized !== '') {
                        $parts[] = $serialized;
                    }
                }
                if (count($parts) === 0) {
                    return '';
                }
                if (count($parts) === 1) {
                    return $parts[0];
                }
                $joined = implode(' OR ', $parts);

                return ($parentType !== null && $parentType !== 'OR') ? "({$joined})" : $joined;
            }

            if ($node instanceof GroupNode) {
                $inner = $serializeSearchNode($node->child);
                if ($inner === '') {
                    return '';
                }

                return '(' . $inner . ')';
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

        $whereClauses = [];
        if (!empty($context['type']) && is_array($context['type']) && count($context['type']) > 0) {
            $types = array_map(static function ($t) {
                return strtolower(trim((string) $t));
            }, $context['type']);
            if (count($types) === 1 && ($types[0] === '0' || $types[0] === 'publication')) {
                $whereClauses[] = 'type is [article](article)';
                $differences[] = 'Publication type mapped to OpenAlex article type.';
            }
        }

        foreach (array_values(array_unique($doiFilters)) as $doiVal) {
            $whereClauses[] = "doi is https://doi.org/{$doiVal}";
        }

        if (!empty($whereClauses)) {
            $oql .= ' where ' . implode(' and ', $whereClauses);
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
            'differences' => array_values(array_unique($differences)),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }
}
