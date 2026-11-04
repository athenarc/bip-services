<?php

use app\components\ResultItem;

/**
 * @var array $rows
 * @var \yii\data\Pagination $pagination
 * @var array $impact_indicators
 * @var \app\models\Spaces|null $space_model
 * @var array $user_votes
 * @var array $own_reading_lists
 * @var array $paper_reading_list_ids
 */

$in_space = isset($space_model) && ($space_model->url_suffix !== null && $space_model->url_suffix !== '');
$current_page = $pagination->page + 1; // Pagination is 0-indexed
$page_size = $pagination->pageSize;
$user_votes = $user_votes ?? [];
$own_reading_lists = $own_reading_lists ?? [];
$paper_reading_list_ids = $paper_reading_list_ids ?? [];

foreach ($rows as $index => $result) {
    $paper_rank = ($current_page - 1) * $page_size + ($index + 1);

    echo ResultItem::widget([
        'impact_indicators' => $impact_indicators,
        'internal_id' => $result['internal_id'],
        'doi' => $result['doi'],
        'dois_num' => $result['dois_num'],
        'openaire_id' => $result['openaire_id'],
        'title' => $result['title'],
        'authors' => $result['authors'],
        'journal' => $result['journal'],
        'year' => $result['year'],
        'concepts' => $result['concepts'],
        'annotations' => $result['annotations'] ?? null,
        'relations' => $result['relations'],
        'has_dataset' => $result['has_dataset'] ?? false,
        'has_software' => $result['has_software'] ?? false,
        'user_id' => $result['user_id'],
        'pop_score' => $result['attrank'],
        'inf_score' => $result['pagerank'],
        'imp_score' => $result['3y_cc'],
        'cc_score' => $result['citation_count'],
        'pop_class' => $result['pop_class'],
        'inf_class' => $result['inf_class'],
        'imp_class' => $result['imp_class'],
        'cc_class' => $result['cc_class'],
        'is_oa' => $result['is_oa'],
        'type' => $result['type'],
        'pubmed_types' => $result['pubmed_types'],
        'search_context' => $result['search_context'],
        'software_metadata' => $result['software_metadata'] ?? null,
        'show' => [
            'concepts' => true,
            'pubmed_types' => ! $in_space || $space_model->has_pubmed_types,
            'annotations' => true,
            'relations' => true,
            'open_access' => true,
            'search_context' => true,
            'copy_link' => false,
            'bookmark' => true,
        ],
        'space_url_suffix' => $space_model->url_suffix ?? null,
        'space_annotation_db' => $space_model->annotation_db ?? null,
        'paper_rank' => $paper_rank,
        'enable_like_dislike_records' => $space_model->enable_like_dislike_records ?? false,
        'enable_like_dislike_annotations' => $space_model->enable_like_dislike_annotations ?? false,
        'user_vote_record' => $user_votes[$result['internal_id']] ?? null,
        'own_reading_lists' => $own_reading_lists,
        'paper_reading_list_ids' => $paper_reading_list_ids[(int) $result['internal_id']] ?? [],
        'bookmark_with_menu' => true,
        'show_add_new_list' => true,
    ]);
}
