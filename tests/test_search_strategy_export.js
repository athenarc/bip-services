/**
 * Unit & Golden Tests for SearchStrategyExporter
 */

const assert = require('assert');
const {
    Exporter,
    Parser,
    PubMedSerializer,
    OpenAlexSerializer,
    ScopusSerializer,
    WebOfScienceSerializer,
    MethodsRecordSerializer,
    HaddawayJsonSerializer,
    formatSearchTimestamp,
} = require('../web/js/searchStrategyExporter');

console.log('Running SearchStrategyExporter Test Suite...\n');

let passedTests = 0;
let totalTests = 0;

function it(desc, fn) {
    totalTests++;
    try {
        fn();
        console.log(`  ✓ ${desc}`);
        passedTests++;
    } catch (err) {
        console.error(`  ✗ ${desc}`);
        console.error(err);
        process.exitCode = 1;
    }
}

// =========================================================================
// 1. Golden Review Query Test
// =========================================================================

it('Golden Query: (osteoporosis OR "bone loss") AND ("machine learning" OR "deep learning" OR "neural network*")', () => {
    const query = '(osteoporosis OR "bone loss") AND ("machine learning" OR "deep learning" OR "neural network*")';
    const context = {
        start_year: 2015,
        end_year: 2025,
        type: ['Publication'],
        is_oa: ['1'],
        totalResults: 1456,
        searchTimestamp: '2026-11-03 11:30:00 (UTC+02:00)',
        openaireGraphVersion: 'v6.0.0',
        dataSnapshotDate: '2026-10-08',
    };

    const res = Exporter.exportAll(query, context);

    // PubMed
    assert(res.translations.pubmed.query.includes('[tiab]'), 'PubMed should include [tiab]');
    assert(res.translations.pubmed.query.includes('2015:2025[dp]'), 'PubMed should include date filter');
    assert(res.translations.pubmed.differences.length > 0, 'PubMed should have differences');

    // OpenAlex
    assert(res.translations.openalex.query.startsWith('get open access works from 2015\u20132025 with ('), 'OpenAlex should follow canonical sentence structure');
    assert(res.translations.openalex.query.includes('in the title or abstract'), 'OpenAlex should specify title or abstract');

    // Scopus
    assert(res.translations.scopus.query.startsWith('TITLE-ABS(('), 'Scopus should wrap with TITLE-ABS');
    assert(res.translations.scopus.query.includes('PUBYEAR > 2014 AND PUBYEAR < 2026'), 'Scopus should have PUBYEAR');

    // Web of Science
    assert(res.translations.wos.query.startsWith('(TI=(') && res.translations.wos.query.includes('OR AB=('), 'WoS should expand TI and AB');
    assert(res.translations.wos.query.includes('PY=2015-2025'), 'WoS should have PY range');

    // Methods Record
    assert(res.methodsRecord.includes('SEARCH STRATEGY REPORT (PRISMA-S)'), 'Methods record title');
    assert(res.methodsRecord.includes('1,456'), 'Methods record formatted count');
    assert(res.methodsRecord.includes('2015 to 2025'), 'Methods record year range');
    assert(res.methodsRecord.includes('OpenAIRE Graph v6.0.0'), 'Methods record graph version');

    // Haddaway JSON
    assert.strictEqual(res.haddaway.object.platform, 'BIP! Finder');
    assert.strictEqual(res.haddaway.object.results_count, 1456);
    assert.strictEqual(res.haddaway.object.filters.start_year, 2015);
    assert.strictEqual(res.haddaway.object.filters.end_year, 2025);
});

// =========================================================================
// 2. Precedence & Unparenthesized Boolean Warnings
// =========================================================================

it('Flags unparenthesized mixed AND and OR', () => {
    const query = 'tumor AND mouse OR rat';
    const res = Exporter.exportAll(query, {});
    assert.strictEqual(res.ast.type, 'Or', 'Standard precedence groups OR at the root');
    assert(res.warnings.length > 0, 'Should produce a warning for unparenthesized mixed boolean');
    assert(res.translations.pubmed.warnings.some(w => w.includes('mixed AND and OR')));
});

it('Does NOT flag when parentheses are explicitly provided', () => {
    const query = '(tumor AND mouse) OR rat';
    const res = Exporter.exportAll(query, {});
    const mixedWarnings = res.warnings.filter(w => w.includes('mixed AND and OR'));
    assert.strictEqual(mixedWarnings.length, 0, 'Parenthesized query should not produce mixed boolean warning');
});

// =========================================================================
// 3. Negation & NOT Handling
// =========================================================================

it('Handles NOT operators and negative prefixes', () => {
    const query = 'cancer NOT mouse';
    const res = Exporter.exportAll(query, {});
    assert(res.translations.pubmed.query.includes('NOT'), 'PubMed should include NOT');
    assert(res.translations.openalex.query.includes('NOT'), 'OpenAlex should include NOT');
    assert(res.translations.scopus.query.includes('AND NOT'), 'Scopus should use AND NOT');
    assert(res.translations.wos.query.includes('NOT'), 'WoS should include NOT');
});

// =========================================================================
// 4. Wildcard Validation & Database Caveats
// =========================================================================

it('Flags short truncations in PubMed (<4 chars) and OpenAlex (<3 chars)', () => {
    const query = 'ne* OR neural*';
    const res = Exporter.exportAll(query, {});
    assert(res.translations.pubmed.warnings.some(w => w.includes('at least 4 characters')), 'PubMed short wildcard warning');
    assert(res.translations.openalex.warnings.some(w => w.includes('at least 3 letters')), 'OpenAlex short wildcard warning');
});

it('Handles single character ? wildcard caveats', () => {
    const query = 'wom?n';
    const res = Exporter.exportAll(query, {});
    assert(res.translations.pubmed.warnings.some(w => w.includes('?')), 'PubMed single char wildcard caveat');
});

// =========================================================================
// 5. Golden Query Battery (10 realistic review queries)
// =========================================================================

const goldenQueries = [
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

goldenQueries.forEach((gq, idx) => {
    it(`Golden Query #${idx + 1}: ${gq.substring(0, 50)}...`, () => {
        const res = Exporter.exportAll(gq, { start_year: 2018, end_year: 2024 });
        assert(res.translations.pubmed.query.length > 0, 'PubMed query generated');
        assert(res.translations.openalex.query.length > 0, 'OpenAlex query generated');
        assert(res.translations.scopus.query.length > 0, 'Scopus query generated');
        assert(res.translations.wos.query.length > 0, 'WoS query generated');
        assert(res.methodsRecord.length > 0, 'Methods record generated');
        assert(res.haddaway.json.length > 0, 'Haddaway JSON generated');
    });
});

// =========================================================================
// 6. Empty or Edge Case Queries
// =========================================================================

it('Handles empty query gracefully', () => {
    const res = Exporter.exportAll('', {});
    assert(res.methodsRecord.includes('(empty query)'), 'Should report empty query');
    assert.strictEqual(res.translations.pubmed.query, '', 'Empty query yields empty pubmed');
});

// =========================================================================
// 7. Saved Strategy Round-trip (Library List storage)
// =========================================================================

it('Correctly round-trips saved search strategy JSON from reading lists', () => {
    const originalQuery = '("machine learning" OR "deep learning") AND healthcare';
    const originalContext = {
        start_year: 2020,
        end_year: 2025,
        type: ['Article'],
        is_oa: ['Open Access'],
        totalResults: 142,
        searchTimestamp: '2026-11-03 14:00:00',
        openaireGraphVersion: 'v6.0.0',
        dataSnapshotDate: '2026-10-08',
    };
    const savedPayload = JSON.stringify({
        query: originalQuery,
        context: originalContext,
        search_params: {
            keywords: originalQuery,
            start_year: 2020,
            end_year: 2025,
        },
        finder_url: '/vbip/web/site/index?keywords=test',
    });

    const parsed = JSON.parse(savedPayload);
    const res = Exporter.exportAll(parsed.query, parsed.context);
    assert(res.methodsRecord.includes('142'), 'Should reflect saved total count');
    assert(res.methodsRecord.includes('2020 to 2025'), 'Should reflect saved year range');
    assert(res.translations.pubmed.query.includes('2020:2025[dp]'), 'PubMed should include date filter');
    assert(res.translations.scopus.query.includes('TITLE-ABS(('), 'Scopus query generated');
    assert(res.translations.wos.query.includes('TI=('), 'WoS query generated');
});

it('Formats search timestamp with unambiguous date, time, and UTC offset', () => {
    const ts = formatSearchTimestamp();
    const pattern = /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} \(UTC[+-]\d{2}:\d{2}\)$/;
    assert(pattern.test(ts), `Timestamp '${ts}' should match YYYY-MM-DD HH:mm:ss (UTC+-HH:mm)`);

    const specificDate = new Date(Date.UTC(2026, 10, 3, 13, 53, 56));
    const formatted = formatSearchTimestamp(specificDate);
    assert(pattern.test(formatted), `Specific date timestamp '${formatted}' should match pattern`);
});

console.log(`\nResults: ${passedTests}/${totalTests} tests passed.`);

