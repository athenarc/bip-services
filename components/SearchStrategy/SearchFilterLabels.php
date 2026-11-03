<?php

namespace app\components\SearchStrategy;

use Yii;

class SearchFilterLabels
{
    /**
     * @return array{work_types: array<string, string>, openness: array<string, string>, pubmed_types: array<string, string>, impact_filters: array<string, string>}
     */
    public static function all(): array
    {
        $params = Yii::$app->params;

        $workTypes = [];
        foreach ($params['work_types'] ?? [] as $key => $item) {
            $workTypes[(string) $key] = $item['name'] ?? '';
        }

        $openness = [];
        foreach ($params['openness'] ?? [] as $key => $item) {
            $openness[(string) $key] = $item['name'] ?? '';
        }

        $pubmedTypes = [];
        foreach ($params['pubmed_types_fields'] ?? [] as $key => $label) {
            $pubmedTypes[(string) $key] = (string) $label;
        }

        $impactClasses = $params['impact_classes'] ?? [];

        return [
            'work_types' => $workTypes,
            'openness' => $openness,
            'pubmed_types' => $pubmedTypes,
            'impact_filters' => [
                'top001' => ucfirst($impactClasses['A']['name'] ?? 'top 0.01%'),
                'top01' => ucfirst($impactClasses['B']['name'] ?? 'top 0.1%'),
                'top1' => ucfirst($impactClasses['C']['name'] ?? 'top 1%'),
                'top10' => ucfirst($impactClasses['D']['name'] ?? 'top 10%'),
                'all' => 'All',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function workTypes(): array
    {
        return self::all()['work_types'];
    }

    /**
     * @return array<string, string>
     */
    public static function openness(): array
    {
        return self::all()['openness'];
    }

    /**
     * @return array<string, string>
     */
    public static function pubmedTypes(): array
    {
        return self::all()['pubmed_types'];
    }

    /**
     * @return array<string, string>
     */
    public static function impactFilters(): array
    {
        return self::all()['impact_filters'];
    }

    /**
     * @param array|null $values
     * @param array<string, string> $map
     * @return array
     */
    public static function humanizeFilterValues(?array $values, array $map): array
    {
        if (!is_array($values) || count($values) === 0) {
            return [];
        }

        $out = [];
        foreach ($values as $v) {
            $key = (string) $v;
            $out[] = array_key_exists($key, $map) ? $map[$key] : $v;
        }

        return $out;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    public static function humanizeImpactTier($value)
    {
        $map = self::impactFilters();
        $key = (string) ($value ?? '');

        return array_key_exists($key, $map) ? $map[$key] : $value;
    }
}
