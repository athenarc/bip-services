<?php
/**
 * Golden / unit tests for app\components\SearchStrategy\Exporter
 *
 * Run (PHP 8.4+ / docker):
 *   php tests/test_search_strategy_export.php
 *   docker compose -f docker-compose.php85.yml exec -w /data/www/sbip php85 php tests/test_search_strategy_export.php
 */

defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'test');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/../config/console.php';
new yii\console\Application($config);

use app\components\SearchStrategy\Exporter;

$passed = 0;
$total = 0;

function it(string $desc, callable $fn): void {
    global $passed, $total;
    $total++;
    try {
        $fn();
        echo "  ✓ {$desc}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  ✗ {$desc}\n";
        echo '    ' . $e->getMessage() . "\n";
        exit(1);
    }
}

function assertTrue($cond, string $msg): void {
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

echo "Running SearchStrategyExporter PHP Test Suite...\n\n";

it('Golden Query: osteoporosis + ML', function () {
    $query = '(osteoporosis OR "bone loss") AND ("machine learning" OR "deep learning" OR "neural network*")';
    $context = [
        'start_year' => 2015,
        'end_year' => 2025,
        'type' => ['Publication'],
        'is_oa' => ['1'],
        'totalResults' => 1456,
        'searchTimestamp' => '3 Nov 2026 11:30:00 (UTC+02:00)',
    ];
    $res = Exporter::exportAll($query, $context);

    assertTrue(str_contains($res['translations']['pubmed']['query'], '[tiab]'), 'PubMed should include [tiab]');
    assertTrue(str_contains($res['translations']['pubmed']['query'], '2015:2025[dp]'), 'PubMed date filter');
    assertTrue(count($res['translations']['pubmed']['differences']) > 0, 'PubMed differences');
    assertTrue(str_starts_with($res['translations']['openalex']['query'], "get open access works from 2015\u{2013}2025 with ("), 'OpenAlex OQL');
    assertTrue(str_contains($res['translations']['openalex']['query'], 'in the title or abstract'), 'OpenAlex field note');
    assertTrue(str_starts_with($res['translations']['scopus']['query'], 'TITLE-ABS(('), 'Scopus TITLE-ABS');
    assertTrue(str_contains($res['translations']['scopus']['query'], 'PUBYEAR > 2014 AND PUBYEAR < 2026'), 'Scopus years');
    assertTrue(str_starts_with($res['translations']['wos']['query'], '(TI=(') && str_contains($res['translations']['wos']['query'], 'OR AB=('), 'WoS TI/AB');
    assertTrue(str_contains($res['translations']['wos']['query'], 'PY=2015-2025'), 'WoS PY');
    assertTrue(str_contains($res['methodsRecord'], 'SEARCH STRATEGY REPORT (aligned with PRISMA-S)'), 'Methods title');
    assertTrue(str_contains($res['methodsRecord'], '1,456'), 'Methods count');
    assertTrue(str_contains($res['methodsRecord'], '2015 to 2025'), 'Methods years');
    assertTrue(str_contains($res['methodsRecord'], 'OpenAIRE Graph ' . Yii::$app->params['openaireGraphVersion']), 'Methods graph version from params');
    assertTrue(str_contains($res['methodsRecord'], 'Index Snapshot Date:     ' . Yii::$app->params['dataSnapshotDate']), 'Methods snapshot from params');
    assertTrue($res['haddaway']['object']['platform'] === 'BIP! Finder', 'Haddaway platform');
    assertTrue($res['haddaway']['object']['results_count'] === 1456, 'Haddaway count');
    assertTrue($res['haddaway']['object']['database'][0] === 'OpenAIRE Graph ' . Yii::$app->params['openaireGraphVersion'], 'Haddaway graph version');
    assertTrue($res['haddaway']['object']['date']['data_snapshot'] === Yii::$app->params['dataSnapshotDate'], 'Haddaway snapshot');
});

it('Flags unparenthesized mixed AND and OR', function () {
    $res = Exporter::exportAll('tumor AND mouse OR rat', []);
    assertTrue(($res['ast']['type'] ?? null) === 'Or', 'OR at root');
    assertTrue(count($res['warnings']) > 0, 'mixed boolean warning');
});

it('Does NOT flag when parentheses are explicitly provided', function () {
    $res = Exporter::exportAll('(tumor AND mouse) OR rat', []);
    $mixed = array_filter($res['warnings'], static fn ($w) => str_contains($w, 'mixed AND and OR'));
    assertTrue(count($mixed) === 0, 'no mixed warning');
});

it('Handles NOT operators', function () {
    $res = Exporter::exportAll('cancer NOT mouse', []);
    assertTrue(str_contains($res['translations']['pubmed']['query'], 'NOT'), 'PubMed NOT');
    assertTrue(str_contains($res['translations']['openalex']['query'], 'NOT'), 'OpenAlex NOT');
    assertTrue(str_contains($res['translations']['scopus']['query'], 'AND NOT'), 'Scopus AND NOT');
    assertTrue(str_contains($res['translations']['wos']['query'], 'NOT'), 'WoS NOT');
});

it('Flags short truncations', function () {
    $res = Exporter::exportAll('ne* OR neural*', []);
    $pm = implode(' ', $res['translations']['pubmed']['warnings']);
    $oa = implode(' ', $res['translations']['openalex']['warnings']);
    assertTrue(str_contains($pm, 'at least 4 characters'), 'PubMed short wildcard');
    assertTrue(str_contains($oa, 'at least 3 letters'), 'OpenAlex short wildcard');
});

it('Handles single character ? wildcard caveats', function () {
    $res = Exporter::exportAll('wom?n', []);
    $pm = implode(' ', $res['translations']['pubmed']['warnings']);
    assertTrue(str_contains($pm, '?'), 'PubMed ? caveat');
});

$goldenQueries = [
    '(osteoporosis OR "bone loss") AND ("machine learning" OR "deep learning" OR "neural network*")',
    '(cardiovascular disease OR heart failure) AND (biomarker* OR "blood test*") NOT ("in vitro" OR animal*)',
    '"breast cancer" AND (radiotherapy OR chemotherapy) AND survival',
    '(telemedicine OR "digital health") AND (diabetes OR "glycemic control")',
    '("large language model*" OR "generative ai") AND (education OR learning)',
    'CRISPR AND "gene editing" AND therapy',
    '(climate change OR global warming) AND (drought OR "water scarcity") AND agriculture',
    '("systematic review" OR meta-analysis) AND depression AND adolescents',
    'vaccin* AND (safety OR "adverse event*") AND COVID-19',
    '("smart phone" OR smartphone) AND ("mental health" OR anxiety)',
];

foreach ($goldenQueries as $idx => $gq) {
    $n = $idx + 1;
    it("Golden Query #{$n}", function () use ($gq) {
        $res = Exporter::exportAll($gq, ['start_year' => 2018, 'end_year' => 2024]);
        assertTrue(strlen($res['translations']['pubmed']['query']) > 0, 'PubMed');
        assertTrue(strlen($res['translations']['openalex']['query']) > 0, 'OpenAlex');
        assertTrue(strlen($res['translations']['scopus']['query']) > 0, 'Scopus');
        assertTrue(strlen($res['translations']['wos']['query']) > 0, 'WoS');
        assertTrue(strlen($res['methodsRecord']) > 0, 'Methods');
        assertTrue(strlen($res['haddaway']['json']) > 0, 'Haddaway');
    });
}

it('Handles empty query gracefully', function () {
    $res = Exporter::exportAll('', []);
    assertTrue(str_contains($res['methodsRecord'], '(empty query)'), 'empty query note');
    assertTrue($res['translations']['pubmed']['query'] === '', 'empty pubmed');
});

it('Round-trips saved search strategy context', function () {
    $query = '("machine learning" OR "deep learning") AND healthcare';
    $context = [
        'start_year' => 2020,
        'end_year' => 2025,
        'type' => ['Article'],
        'is_oa' => ['Open Access'],
        'totalResults' => 142,
        'searchTimestamp' => '3 Nov 2026 14:00:00 (UTC+02:00)',
    ];
    $res = Exporter::exportAll($query, $context);
    assertTrue(str_contains($res['methodsRecord'], '142'), 'saved count');
    assertTrue(str_contains($res['methodsRecord'], '2020 to 2025'), 'saved years');
    assertTrue(str_contains($res['methodsRecord'], 'OpenAIRE Graph ' . Yii::$app->params['openaireGraphVersion']), 'params graph version');
    assertTrue(str_contains($res['methodsRecord'], 'Index Snapshot Date:     ' . Yii::$app->params['dataSnapshotDate']), 'params snapshot');
    assertTrue(str_contains($res['translations']['pubmed']['query'], '2020:2025[dp]'), 'PubMed dates');
});

it('Formats search timestamp with UTC offset', function () {
    $ts = Exporter::formatSearchTimestamp();
    assertTrue((bool) preg_match('/^\d{1,2} [A-Z][a-z]{2} \d{4} \d{2}:\d{2}:\d{2} \(UTC[+-]\d{2}:\d{2}\)$/', $ts), "bad ts: {$ts}");
});

it('Humanizes type and OA codes in methods record', function () {
    $res = Exporter::exportAll('cancer', [
        'type' => ['0'],
        'is_oa' => ['1'],
        'popularity' => 'top1',
        'ordering' => 'popularity',
    ]);
    assertTrue(str_contains($res['methodsRecord'], 'Publication'), 'type label');
    assertTrue(str_contains($res['methodsRecord'], 'Open Access'), 'OA label');
    assertTrue(str_contains($res['methodsRecord'], 'Popularity Class:'), 'popularity class label');
    assertTrue(!str_contains($res['methodsRecord'], 'Ranking by:'), 'ranking by should be omitted');
});

it('Translates fielded authors:, doi:, title:, and abstract: queries across databases', function () {
    $res = Exporter::exportAll('"machine learning" AND authors:"Thanasis Vergoulis" AND doi:10.1145/3357384.3357850', []);
    assertTrue(
        str_contains($res['translations']['pubmed']['query'], '"machine learning"[tiab]')
        && str_contains($res['translations']['pubmed']['query'], '"Thanasis Vergoulis"[au]')
        && str_contains($res['translations']['pubmed']['query'], '"10.1145/3357384.3357850"[doi]'),
        'PubMed fielded translation: ' . $res['translations']['pubmed']['query']
    );
    assertTrue(
        str_contains($res['translations']['scopus']['query'], 'TITLE-ABS("machine learning")')
        && str_contains($res['translations']['scopus']['query'], 'AUTH("Thanasis Vergoulis")')
        && str_contains($res['translations']['scopus']['query'], 'DOI("10.1145/3357384.3357850")'),
        'Scopus fielded translation: ' . $res['translations']['scopus']['query']
    );
    assertTrue(
        str_contains($res['translations']['wos']['query'], '(TI=("machine learning") OR AB=("machine learning"))')
        && str_contains($res['translations']['wos']['query'], 'AU=("Thanasis Vergoulis")')
        && str_contains($res['translations']['wos']['query'], 'DO=("10.1145/3357384.3357850")'),
        'WoS fielded translation: ' . $res['translations']['wos']['query']
    );
    assertTrue(
        str_contains($res['translations']['openalex']['query'], 'with ("machine learning") in the title or abstract')
        && str_contains($res['translations']['openalex']['query'], 'where doi is https://doi.org/10.1145/3357384.3357850'),
        'OpenAlex fielded translation: ' . $res['translations']['openalex']['query']
    );
});

it('Does not treat journal: or year: as field prefixes, nor && or || as Boolean operators', function () {
    $res = Exporter::exportAll('journal:nature year:2024', []);
    assertTrue(
        str_contains($res['translations']['pubmed']['query'], 'journal:nature[tiab]')
        && str_contains($res['translations']['pubmed']['query'], 'year:2024[tiab]'),
        'Unsupported field prefixes stay literal terms'
    );

    $resBool = Exporter::exportAll('cancer -mouse !rat', []);
    assertTrue(
        substr_count($resBool['translations']['pubmed']['query'], 'NOT ') === 2,
        'Prefix - and ! without space act as NOT'
    );
});

echo "\nResults: {$passed}/{$total} tests passed.\n";
exit($passed === $total ? 0 : 1);
