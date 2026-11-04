<?php
/**
 * Unit checks for SearchForm fielded-query helpers.
 *
 * Run:
 *   php tests/test_search_form_fielded_query.php
 *   docker compose -f docker-compose.php85.yml exec -w /data/www/sbip php85 php tests/test_search_form_fielded_query.php
 */

defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'test');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/../config/console.php';
new yii\console\Application($config);

use app\models\SearchForm;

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

function assertSame($expected, $actual, string $msg): void {
    if ($expected !== $actual) {
        throw new RuntimeException($msg . ' expected ' . var_export($expected, true) . ' got ' . var_export($actual, true));
    }
}

function assertTrue($cond, string $msg): void {
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

echo "SearchForm fielded query helpers\n";

it('default query fields are title and abstract only', function () {
    assertSame('title abstract', SearchForm::DEFAULT_QUERY_FIELDS, 'DEFAULT_QUERY_FIELDS');
});

it('parseDoi validates DOI shape for bare and prefixed values', function () {
    assertSame('10.1234/abc', SearchForm::parseDoi('10.1234/abc'), 'bare');
    assertSame('10.1234/abc', SearchForm::parseDoi('doi:10.1234/abc'), 'doi: prefix');
    assertSame('10.1234/abc', SearchForm::parseDoi('https://doi.org/10.1234/abc'), 'doi.org');
    assertSame(null, SearchForm::parseDoi('atrapos'), 'free text');
    assertSame(null, SearchForm::parseDoi('not-a-doi'), 'invalid');
});

it('standalone DOI detection uses parseDoi on the whole query', function () {
    assertSame('10.1234/abc', SearchForm::extractStandaloneDoi('doi:10.1234/abc'), 'doi: prefix');
    assertSame(null, SearchForm::extractStandaloneDoi('atrapos'), 'free text');
    assertSame(null, SearchForm::extractStandaloneDoi('atrapos doi:10.1234/abc'), 'mixed is not standalone');
});

it('normalizeFieldedDoiClauses quotes only values accepted by parseDoi', function () {
    assertSame(
        'cancer AND doi:"10.1234/abc"',
        SearchForm::normalizeFieldedDoiClauses('cancer AND doi:10.1234/abc'),
        'mixed doi'
    );
    assertSame(
        'doi:"10.1234/abc"',
        SearchForm::normalizeFieldedDoiClauses('doi:10.1234/abc'),
        'doi only fielded'
    );
    assertSame(
        'doi:"10.1234/abc"',
        SearchForm::normalizeFieldedDoiClauses('doi:"10.1234/abc"'),
        'already quoted'
    );
    assertSame('doi:not-a-doi', SearchForm::normalizeFieldedDoiClauses('doi:not-a-doi'), 'invalid left alone');
    assertSame('atrapos', SearchForm::normalizeFieldedDoiClauses('atrapos'), 'no doi');
});

it('keywordsForHighlighting strips field prefixes and booleans', function () {
    $kw = SearchForm::keywordsForHighlighting('atrapos AND authors:Chatzopoulos');
    assertTrue(in_array('atrapos', $kw, true), 'keeps untagged term');
    assertTrue(in_array('Chatzopoulos', $kw, true), 'keeps author value');
    assertTrue(!in_array('AND', $kw, true), 'drops AND');
    assertTrue(!in_array('authors:Chatzopoulos', $kw, true), 'drops fielded token');

    $kw2 = SearchForm::keywordsForHighlighting('title:atrapos OR abstract:metapath');
    assertTrue(in_array('atrapos', $kw2, true), 'title value');
    assertTrue(in_array('metapath', $kw2, true), 'abstract value');
});

echo "\n{$passed}/{$total} passed\n";
exit($passed === $total ? 0 : 1);
