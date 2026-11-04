<?php

namespace app\components\SearchStrategy\Serializers;

use app\components\SearchStrategy\Exporter;
use app\components\SearchStrategy\SearchFilterLabels;

class MethodsRecordSerializer
{
    /**
     * @param array $context
     */
    public static function serialize(array $context = []): string
    {
        $lines = [];
        $divider = '================================================================================';

        $lines[] = $divider;
        $lines[] = 'SEARCH STRATEGY REPORT (aligned with PRISMA-S)';
        $lines[] = $divider;
        $lines[] = 'Database / Search Engine: BIP! Finder (https://bip.imsi.athenarc.gr)';
        $lines[] = 'Date & Time of Search:   ' . ($context['searchTimestamp'] ?? Exporter::formatSearchTimestamp());
        $totalResults = $context['totalResults'] ?? 0;
        $lines[] = 'Total Results Retrieved: ' . ($totalResults ? number_format((int) $totalResults) : '0');
        $lines[] = '';
        $lines[] = 'DATA SOURCE & SNAPSHOT';
        $lines[] = 'Knowledge Base:          OpenAIRE Graph ' . \Yii::$app->params['openaireGraphVersion'];
        $lines[] = 'Index Snapshot Date:     ' . \Yii::$app->params['dataSnapshotDate'];
        $lines[] = '';
        $lines[] = 'SEARCH QUERY (as executed)';
        $queryText = isset($context['query']) ? (string) $context['query'] : '';
        $lines[] = ($queryText === '') ? '(empty query)' : $queryText;
        $lines[] = '';
        $lines[] = 'ACTIVE FILTERS';

        $typeLabels = SearchFilterLabels::humanizeFilterValues(
            $context['type'] ?? null,
            SearchFilterLabels::workTypes()
        );
        $oaLabelsHuman = SearchFilterLabels::humanizeFilterValues(
            $context['is_oa'] ?? null,
            SearchFilterLabels::openness()
        );

        $filterCount = 0;

        if (!empty($context['start_year']) || !empty($context['end_year'])) {
            $filterCount++;
            $start = !empty($context['start_year']) ? $context['start_year'] : 'Earliest';
            $end = !empty($context['end_year']) ? $context['end_year'] : 'Latest';
            $lines[] = "- Publication Years:     {$start} to {$end}";
        }

        if (count($typeLabels) > 0) {
            $filterCount++;
            $lines[] = '- Research Product Type: ' . implode(', ', $typeLabels);
        }

        if (count($oaLabelsHuman) > 0) {
            $filterCount++;
            $lines[] = '- Open Access / Access:  ' . implode(', ', $oaLabelsHuman);
        }

        $pubmedTypeLabels = SearchFilterLabels::humanizeFilterValues(
            $context['pubmed_types'] ?? null,
            SearchFilterLabels::pubmedTypes()
        );
        if (count($pubmedTypeLabels) > 0) {
            $filterCount++;
            $lines[] = '- NLM / PubMed Types:    ' . implode(', ', $pubmedTypeLabels);
        }

        if (!empty($context['topics']) && is_array($context['topics']) && count($context['topics']) > 0) {
            $filterCount++;
            $lines[] = '- Topics / Concepts:     ' . implode(', ', $context['topics']);
        }

        if (!empty($context['influence']) && $context['influence'] !== 'all') {
            $filterCount++;
            $lines[] = '- Influence Tier:        ' . SearchFilterLabels::humanizeImpactTier($context['influence']);
        }

        if (!empty($context['popularity']) && $context['popularity'] !== 'all') {
            $filterCount++;
            $lines[] = '- Popularity Class:      ' . SearchFilterLabels::humanizeImpactTier($context['popularity']);
        }

        if (!empty($context['impulse']) && $context['impulse'] !== 'all') {
            $filterCount++;
            $lines[] = '- Impulse Tier:          ' . SearchFilterLabels::humanizeImpactTier($context['impulse']);
        }

        if (!empty($context['cc']) && $context['cc'] !== 'all') {
            $filterCount++;
            $lines[] = '- Citation Count Tier:   ' . SearchFilterLabels::humanizeImpactTier($context['cc']);
        }

        if ($filterCount === 0) {
            $lines[] = '- (No filters applied)';
        }

        $lines[] = '';
        $lines[] = 'SEARCH LOGIC & RANKING NOTE';
        $lines[] =
            'BIP! Finder matches research works according to Boolean query terms (searching title and ' .
            'abstract by default, or specific fields when title:, abstract:, authors:, or doi: prefixes ' .
            'are used) and active filters. Impact-based ranking (popularity, influence, impulse, ' .
            'citation count) determines the display order but does not alter which works match. ' .
            'The search strategy defines a complete result set, not a top-k list.';
        $lines[] = $divider;

        return implode("\n", $lines);
    }
}
