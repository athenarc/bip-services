<?php

namespace app\components\SearchStrategy\Serializers;

use app\components\SearchStrategy\Exporter;
use app\components\SearchStrategy\SearchFilterLabels;

class HaddawayJsonSerializer
{
    /**
     * @param array $context
     * @return array{object: array, json: string}
     */
    public static function serialize(array $context = []): array
    {
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d');

        $data = [
            'platform' => 'BIP! Finder',
            'database' => ['OpenAIRE Graph ' . \Yii::$app->params['openaireGraphVersion']],
            'search_string' => $context['query'] ?? '',
            'date' => [
                'search_conducted' => $today,
                'search_timestamp' => $context['searchTimestamp'] ?? Exporter::formatSearchTimestamp(),
                'data_snapshot' => \Yii::$app->params['dataSnapshotDate'],
            ],
            'results_count' => $context['totalResults'] ?? 0,
            'record_info' => [
                'source' => 'BIP! Finder automated export',
                'url' => 'https://bip.imsi.athenarc.gr',
                'specification' => 'Aligned with Haddaway et al. (2022), Campbell Systematic Reviews 18(4): e1288',
                'ranking_note' =>
                    "BIP! Finder's impact-based ranking orders results but does not alter which works match. " .
                    'The strategy defines a set, not a top-k list.',
            ],
            'filters' => self::buildExplicitFilters($context),
            'authors' => [],
        ];

        return [
            'object' => $data,
            'json' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * Include only filters that were explicitly set (omit null/empty/default "all").
     *
     * @param array $context
     * @return array
     */
    private static function buildExplicitFilters(array $context): array
    {
        $filters = [];

        $startYear = isset($context['start_year']) ? (int) $context['start_year'] : 0;
        if ($startYear > 0) {
            $filters['start_year'] = $startYear;
        }

        $endYear = isset($context['end_year']) ? (int) $context['end_year'] : 0;
        if ($endYear > 0) {
            $filters['end_year'] = $endYear;
        }

        $typeLabels = SearchFilterLabels::humanizeFilterValues(
            is_array($context['type'] ?? null) ? $context['type'] : null,
            SearchFilterLabels::workTypes()
        );
        if (count($typeLabels) > 0) {
            $filters['type'] = $typeLabels;
        }

        $oaLabels = SearchFilterLabels::humanizeFilterValues(
            is_array($context['is_oa'] ?? null) ? $context['is_oa'] : null,
            SearchFilterLabels::openness()
        );
        if (count($oaLabels) > 0) {
            $filters['is_oa'] = $oaLabels;
        }

        $pubmedTypeLabels = SearchFilterLabels::humanizeFilterValues(
            is_array($context['pubmed_types'] ?? null) ? $context['pubmed_types'] : null,
            SearchFilterLabels::pubmedTypes()
        );
        if (count($pubmedTypeLabels) > 0) {
            $filters['pubmed_types'] = $pubmedTypeLabels;
        }

        $topics = $context['topics'] ?? null;
        if (is_array($topics) && count($topics) > 0) {
            $filters['topics'] = array_values($topics);
        }

        $impact = [];
        foreach (['influence' => 'influence', 'popularity' => 'popularity', 'impulse' => 'impulse', 'cc' => 'citation_count'] as $ctxKey => $outKey) {
            $value = $context[$ctxKey] ?? null;
            if ($value !== null && $value !== '' && $value !== 'all') {
                $impact[$outKey] = SearchFilterLabels::humanizeImpactTier($value);
            }
        }
        if (!empty($impact)) {
            $filters['impact'] = $impact;
        }

        return $filters;
    }
}
