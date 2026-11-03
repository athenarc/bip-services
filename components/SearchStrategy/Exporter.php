<?php

namespace app\components\SearchStrategy;

use app\components\SearchStrategy\Nodes\Ast;
use app\components\SearchStrategy\Serializers\HaddawayJsonSerializer;
use app\components\SearchStrategy\Serializers\MethodsRecordSerializer;
use app\components\SearchStrategy\Serializers\OpenAlexSerializer;
use app\components\SearchStrategy\Serializers\PubMedSerializer;
use app\components\SearchStrategy\Serializers\ScopusSerializer;
use app\components\SearchStrategy\Serializers\WebOfScienceSerializer;

class Exporter
{
    /**
     * Format a timestamp as "j M Y H:i:s (UTC±HH:mm)", e.g. "7 Sep 2026 14:30:00 (UTC+02:00)".
     *
     * @param \DateTimeInterface|null $d
     */
    public static function formatSearchTimestamp(?\DateTimeInterface $d = null): string
    {
        if ($d === null) {
            $dateObj = new \DateTimeImmutable();
        } elseif ($d instanceof \DateTimeImmutable) {
            $dateObj = $d;
        } else {
            $dateObj = \DateTimeImmutable::createFromInterface($d);
        }

        $offsetMin = (int) ($dateObj->getOffset() / 60);
        $sign = $offsetMin >= 0 ? '+' : '-';
        $offsetH = str_pad((string) (int) floor(abs($offsetMin) / 60), 2, '0', STR_PAD_LEFT);
        $offsetM = str_pad((string) (abs($offsetMin) % 60), 2, '0', STR_PAD_LEFT);

        return $dateObj->format('j M Y H:i:s') . " (UTC{$sign}{$offsetH}:{$offsetM})";
    }

    /**
     * Parse and export a BIP! Finder query into PRISMA-S / Haddaway records and database translations.
     *
     * @param string $queryStr
     * @param array $rawContext
     * @return array{
     *     ast: array|null,
     *     inspection: array,
     *     methodsRecord: string,
     *     haddaway: array,
     *     translations: array,
     *     warnings: string[]
     * }
     */
    public static function exportAll(string $queryStr, array $rawContext = []): array
    {
        $parser = new Parser($queryStr);
        $ast = $parser->parse();

        $context = array_merge($rawContext, [
            'query' => $queryStr,
            'hasUnparenthesizedMixedBool' => $parser->hasUnparenthesizedMixedBool,
            'hasImpactFilter' => (
                (!empty($rawContext['influence']) && $rawContext['influence'] !== 'all')
                || (!empty($rawContext['popularity']) && $rawContext['popularity'] !== 'all')
                || (!empty($rawContext['impulse']) && $rawContext['impulse'] !== 'all')
                || (!empty($rawContext['cc']) && $rawContext['cc'] !== 'all')
            ),
            'hasSpaceAnnotations' => !empty($rawContext['annotations']) && is_array($rawContext['annotations'])
                && count($rawContext['annotations']) > 0,
        ]);

        $inspection = QueryInspector::inspect($ast);

        $pubmed = PubMedSerializer::serialize($ast, $context);
        $openalex = OpenAlexSerializer::serialize($ast, $context);
        $scopus = ScopusSerializer::serialize($ast, $context);
        $wos = WebOfScienceSerializer::serialize($ast, $context);
        $methodsRecord = MethodsRecordSerializer::serialize($context);
        $haddaway = HaddawayJsonSerializer::serialize($context);

        return [
            'ast' => Ast::toArray($ast),
            'inspection' => $inspection,
            'methodsRecord' => $methodsRecord,
            'haddaway' => $haddaway,
            'translations' => [
                'pubmed' => $pubmed,
                'openalex' => $openalex,
                'scopus' => $scopus,
                'wos' => $wos,
            ],
            'warnings' => array_merge(
                $pubmed['warnings'],
                $openalex['warnings'],
                $scopus['warnings'],
                $wos['warnings']
            ),
        ];
    }
}
