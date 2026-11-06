<?php
use yii\helpers\Html;

// Wrap each term in parentheses only if it contains multiple words (spaces)
$wrapIfMultipleWords = function ($term) {
    return (strpos(trim($term), ' ') !== false) ? '(' . $term . ')' : $term;
};

// Drop suggestions already present in the current search keywords
$filterAbsentFromKeywords = function ($synonymTerms, $keywords) {
    $keywordsLower = mb_strtolower(trim((string) $keywords));
    if ($keywordsLower === '' || empty($synonymTerms)) {
        return array_values($synonymTerms ?? []);
    }

    $filtered = [];
    foreach ($synonymTerms as $term) {
        $termLower = mb_strtolower(trim((string) $term));
        if ($termLower === '') {
            continue;
        }

        $pattern = '/(?<![\p{L}\p{N}_])' . preg_quote($termLower, '/') . '(?![\p{L}\p{N}_])/u';
        if (! preg_match($pattern, $keywordsLower)) {
            $filtered[] = $term;
        }
    }

    return $filtered;
};

// Function to build expanded keywords for a specific set of synonyms
$buildExpandedKeywords = function ($keywords, $synonymTerms) use ($wrapIfMultipleWords) {
    $expandedKeywords = trim($keywords ?? '');
    $wrappedSynonyms = ! empty($synonymTerms) ? array_map($wrapIfMultipleWords, $synonymTerms) : [];

    if (! empty($expandedKeywords) && ! empty($wrappedSynonyms)) {
        return $wrapIfMultipleWords($expandedKeywords) . ' OR ' . implode(' OR ', $wrappedSynonyms);
    } elseif (! empty($wrappedSynonyms)) {
        return implode(' OR ', $wrappedSynonyms);
    }

    return ! empty($expandedKeywords) ? $wrapIfMultipleWords($expandedKeywords) : '';
};

$visibleExpansions = [];
foreach ($synonyms_expansions as $expansion) {
    $expansionSynonyms = $filterAbsentFromKeywords($expansion['synonyms'] ?? [], $current_keywords);
    if (empty($expansionSynonyms)) {
        continue;
    }
    $visibleExpansions[] = [
        'display_name' => $expansion['display_name'] ?? 'entity',
        'synonyms' => $expansionSynonyms,
    ];
}

if (empty($visibleExpansions)) {
    return;
}

?>

<div id="synonyms" class="row synonyms-panel">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-body grey-text synonyms-panel-body">
                <?php foreach ($visibleExpansions as $index => $expansion):
                    $displayName = Html::encode($expansion['display_name']);
                    $expansionSynonyms = $expansion['synonyms'];
                    $synonymsText = implode(', ', array_map(static function ($syn) {
                        return Html::encode($syn);
                    }, $expansionSynonyms));
                    $expandedKeywords = $buildExpandedKeywords($current_keywords, $expansionSynonyms);
                    ?>
                    <div class="synonyms-expansion<?= $index > 0 ? ' synonyms-expansion-spaced' : '' ?>">
                        <div class="synonyms-bang" aria-hidden="true">!</div>
                        <div class="synonyms-expansion-main">
                            <p class="synonyms-message">
                                Looking for a <strong><?= $displayName ?></strong>?
                                Broaden your search with related terms:
                            </p>
                            <p class="synonyms-query"><?= $synonymsText ?></p>
                        </div>
                        <div class="synonyms-expansion-action">
                            <button type="button"
                                    class="btn btn-custom-color btn-sm expand-search-btn"
                                    data-expanded-keywords="<?= Html::encode($expandedKeywords) ?>">
                                <i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i> Expand search
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
