<?php

/**
 * @var string $background_class '' or the classes of the element's background colour
 */

use yii\bootstrap\Modal;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;


// "No colour": a plain box, without background or border (profile-bg-none).
$this->registerCssFile('@web/css/profile-backgrounds.css');
$this->registerCssFile('@web/css/radar-chart-modal.css');
$boxClass = $background_class !== '' ? $background_class : 'profile-bg-none';

// Ids of the chart modals: unique per Facets element (a profile may have several).
$chartSuffix = ! empty($facet_element_id) ? '-' . (int) $facet_element_id : '';
$topicsModalId = 'topics-stats-modal' . $chartSuffix;
$rolesModalId = 'credit-stats-modal' . $chartSuffix;
?>

<div class="row">
    <div class="col-xs-12">
        <div class="well profile <?= $boxClass ?>">
            <?php
                // Try to extract the first defined list_id from any facet type
                $linked_id = null;

                foreach ($element_config as $section) {
                    if (is_array($section) && isset($section['linked_contribution_element_id'])) {
                        $linked_id = $section['linked_contribution_element_id'];
                        break;
                    }
                }
                // Set selected filters from controller-provided selected_per_list
                $selected_topics = $selected_per_list[$linked_id]['topics'] ?? [];
                $selected_roles = $selected_per_list[$linked_id]['roles'] ?? [];
                $selected_accesses = $selected_per_list[$linked_id]['accesses'] ?? [];
                $selected_types = $selected_per_list[$linked_id]['types'] ?? [];
                $facetPreviewLimit = 10;
                $renderFacetToggle = static function (int $itemsCount): string {
                    if ($itemsCount <= 10) {
                        return '';
                    }

                    return '<button type="button" class="btn btn-xs js-facet-see-more facet-see-more-btn grey-link fs-inherit" aria-expanded="false">Show more</button>';
                };

            ?>
            
            <div>
                <?php if (isset($current_cv_narrative)): ?>
                    <h4>
                        <div class = "flex-no-wrap justify-between">
                            <div id="current_cv_narrative_id" class = "sr-only"><?=$current_cv_narrative->id?></div>
                            <div id="current_cv_narrative_papers" class = "sr-only"><?=$current_cv_narrative->papers?></div>
                            <div style = "margin-right:5px">
                            <span id="current_cv_narrative_title"><?=$current_cv_narrative->title?></span>
                            <?php if ($edit_perm): ?>
                                <span title="This narrative is <?=(! $current_cv_narrative->is_public || ! $researcher->is_public) ? 'private' : 'public' ?>, please go to your settings to toggle its visibility.<?= (! $current_cv_narrative->is_public || ! $researcher->is_public) ? ' Please also make sure that your Scholar profile is also public to allow public access to this narrative.' : ''?>" class="grey-text"><?=(! $current_cv_narrative->is_public || ! $researcher->is_public) ? '<i class="fa-solid
                                fa-eye-slash fa-xs"></i>' : '<i class="fa-solid fa-eye fa-xs"></i>' ?></span>
                            <?php endif; ?>

                            </div>

                            <?php if ($edit_perm): ?>
                                <div style = "flex-shrink:0">
                                <a id ="cv-narrative-edit-button" href="#" class="grey-link" title="Edit current CV narrative"><i class="fa-solid fa-pen fa-xs"></i></a>
                                    <a id ="cv-narrative-delete-button" href="<?= Url::to(['scholar/delete-cv-narrative/', 'selected_cv_narrative_id' => $current_cv_narrative->id]) ?>"  class="grey-link" title="Delete current CV narrative"><i class="fa-solid fa-trash fa-xs"></i></a>
                                </div>
                            <?php endif; ?>

                        </div>
                    </h4>
                    <div id="current_cv_narrative_description" class="tiny-mce-body-cv-narrative"><?=$current_cv_narrative->description?></div>

                <?php else : ?>
                    <?php if (isset($element_config['linked_contribution_element_name'])): ?>
                        <div class="facet-row">
                            <div class="facet-header grey-text">
                                <i class="fa fa-link" aria-hidden="true"></i>
                                <strong>Linked contribution list</strong>: <?= Html::encode($element_config['linked_contribution_element_name']) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($element_config['Topics'])): ?>
                        <div class="facet-row">
                            <div class="facet-header grey-text">
                                <i class="fa-solid fa-atom" aria-hidden="true"></i>
                                <strong>
                                    <span role="button" data-toggle="popover" data-placement="auto" 
                                        title="<b>Topics</b>" 
                                        data-content="<div><span class='green-bip'></span> Topics are abstract concepts that works are about. In particular, we use the (L2) topics from OpenAlex. <a target='_blank' class='green-bip' href='https://docs.openalex.org/api-entities/concepts'><br/>see more <i class='fa fa-external-link-square' aria-hidden='true'></i></a></div>"> 
                                        Topics <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                                    </span>
                                    <?php if ($element_config['Topics']['visualize_opt'] === 1): ?>
                                        <i id="viz-topics<?= $chartSuffix ?>" 
                                        class="fa-solid fa-chart-pie main-green" 
                                        role="button"
                                        title="Show topics chart" 
                                        data-toggle="modal" 
                                        data-target="#<?= $topicsModalId ?>"></i>
                                    <?php endif; ?>
                                </strong>
                                <?= (! empty($selected_topics))
                                    ? ' <button type="button" class="btn btn-xs" onclick="clearFacet(' . $linked_id . ', \'topics\')">clear <i role="button" class="fa-solid fa-xmark"></i></button>'
                                    : '' ?>
                                <br/>
                            </div>

                            <?php if (empty($result['facets']['topics']['counts'])): ?>
                                <span id="topic-facet-items-<?= $linked_id ?>">-</span>
                            <?php else:
                                $counts = $result['facets']['topics']['counts'];
                                echo Html::checkboxList(
                                    "lists[${linked_id}][topics]",
                                    $selected_topics,
                                    $result['facets']['topics']['options'],
                                    [
                                        'id' => "topic-facet-items-${linked_id}",
                                        'style' => ['display' => 'inline'],
                                        'item' => function ($index, $label, $name, $checked, $value) use ($counts, $formId, $element_config, $linked_id, $facetPreviewLimit) {
                                            $btn_class = ($checked) ? 'btn-success' : 'btn-default';
                                            $disabled = ($checked) ? '' : 'disabled=disabled';
                                            $hidden_class = ($index >= $facetPreviewLimit && ! $checked) ? ' facet-item-hidden' : '';
                                            $badge_number = ($element_config['Topics']['numbers_opt'] === 1 && isset($counts[$value]))
                                                ? "<span class='badge badge-primary'>{$counts[$value]}</span>"
                                                : '';

                                            return "<button id='topic-${value}-list${linked_id}' 
                                                            type='button' 
                                                            class='btn btn-xs ${btn_class} facet-item${hidden_class}'
                                                            data-list-id='${linked_id}'
                                                            data-facet='topics'>
                                                        <input id='topic-${value}-list${linked_id}-i' 
                                                            name='lists[${linked_id}][topics][]' 
                                                            value='${value}' 
                                                            form='${formId}' 
                                                            type='hidden' 
                                                            ${disabled}/>
                                                        ${label} ${badge_number}
                                                    </button>";
                                        }
                                    ]
                                );
                                echo $renderFacetToggle(count($result['facets']['topics']['options']));
                            endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($element_config['Roles'])): ?>
                        <div class="facet-row">
                            <div class="facet-header grey-text">
                                <i class="fa fa-briefcase" aria-hidden="true"></i>
                                <strong>
                                    <span role="button" data-toggle="popover" data-placement="auto" 
                                        title="<b>Contribution roles</b>" 
                                        data-content="<div><span class='green-bip'></span> Describes the specific nature of the researcher's contribution to the research work.</div>">
                                        Contribution roles <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                                    </span>
                                    <?php if ($element_config['Roles']['visualize_opt'] === 1): ?>
                                        <i id="viz-roles<?= $chartSuffix ?>" 
                                        class="fa-solid fa-chart-pie main-green" 
                                        role="button"
                                        title="Show contribution roles chart" 
                                        data-toggle="modal" 
                                        data-target="#<?= $rolesModalId ?>"></i>
                                    <?php endif; ?>
                                </strong>
                                <?= (! empty($selected_roles))
                                    ? ' <button type="button" class="btn btn-xs" onclick="clearFacet(' . $linked_id . ', \'roles\')">clear <i role="button" class="fa-solid fa-xmark"></i></button>'
                                    : '' ?>
                                <br/>
                            </div>

                            <?php
                                $role_facet_container_id = 'role-facet-items-' . ($facet_element_id ?? $linked_id);
                                $software_role_icon = "<i class='fa fa-code' aria-hidden='true' title='" . Html::encode('Software contribution role') . "'></i>&#160;";
                            ?>
                            <?php if (empty($result['facets']['roles']['counts'])): ?>
                                <span id="<?= $role_facet_container_id ?>" class="js-role-facet-items" data-linked-list-id="<?= (int) $linked_id ?>">-</span>
                            <?php else:
                                $counts = $result['facets']['roles']['counts'];
                                $software_role_ids = array_keys(Yii::$app->params['involvement_fields']['software'] ?? []);
                                $facet_suffix = ! empty($facet_element_id) ? $facet_element_id : $linked_id;
                                echo Html::checkboxList(
                                    "lists[${linked_id}][roles]",
                                    $selected_roles,
                                    $result['facets']['roles']['options'],
                                    [
                                        'id' => $role_facet_container_id,
                                        'class' => 'js-role-facet-items',
                                        'data-linked-list-id' => $linked_id,
                                        'style' => ['display' => 'inline'],
                                        'item' => function ($index, $label, $name, $checked, $value) use ($counts, $formId, $element_config, $linked_id, $software_role_ids, $software_role_icon, $facet_suffix, $facetPreviewLimit) {
                                            $btn_class = $checked ? 'btn-success' : 'btn-default';
                                            $disabled = $checked ? '' : 'disabled=disabled';
                                            $hidden_class = ($index >= $facetPreviewLimit && ! $checked) ? ' facet-item-hidden' : '';
                                            $badge_number = ($element_config['Roles']['numbers_opt'] === 1 && isset($counts[$value]))
                                                ? "<span class='badge badge-primary'>{$counts[$value]}</span>"
                                                : '';
                                            $role_icon = in_array((string) $value, $software_role_ids, true) ? $software_role_icon : '';

                                            return "<button id='role-${value}-facet${facet_suffix}' 
                                                            type='button' 
                                                            class='btn btn-xs ${btn_class} facet-item${hidden_class}'
                                                            data-list-id='${linked_id}'
                                                            data-facet='roles'>
                                                        <input id='role-${value}-facet${facet_suffix}-i' 
                                                            name='lists[${linked_id}][roles][]' 
                                                            value='${value}' 
                                                            form='${formId}' 
                                                            type='hidden' 
                                                            ${disabled}/>
                                                        {$role_icon}{$label} {$badge_number}
                                                    </button>";
                                        }
                                    ]
                                );
                                echo $renderFacetToggle(count($result['facets']['roles']['options']));
                            endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($element_config['Availability'])): ?>
                        <div class="facet-row">
                            <div class="facet-header grey-text">
                                <i class="fas fa-lock-open" aria-hidden="true" title="Open access data"></i> 
                                <strong>Availability</strong>
                                <?= (! empty($selected_accesses))
                                    ? ' <button type="button" class="btn btn-xs" onclick="clearFacet(' . $linked_id . ', \'accesses\')">clear <i role="button" class="fa-solid fa-xmark"></i></button>'
                                    : '' ?>
                                <br/>
                            </div>

                            <?php if (empty($result['facets']['accesses']['counts'])): ?>
                                <span id="access-facet-items-<?= $linked_id ?>">-</span>
                            <?php else:
                                $counts = $result['facets']['accesses']['counts'];
                                echo Html::checkboxList(
                                    "lists[${linked_id}][accesses]",
                                    $selected_accesses,
                                    $result['facets']['accesses']['options'],
                                    [
                                        'id' => "access-facet-items-${linked_id}",
                                        'style' => ['display' => 'inline'],
                                        'item' => function ($index, $label, $name, $checked, $value) use ($counts, $formId, $element_config, $linked_id, $facetPreviewLimit) {
                                            $btn_class = ($checked) ? 'btn-success' : 'btn-default';
                                            $disabled = ($checked) ? '' : 'disabled=disabled';
                                            $label = $label['name'];
                                            $hidden_class = ($index >= $facetPreviewLimit && ! $checked) ? ' facet-item-hidden' : '';
                                            $badge_number = ($element_config['Availability']['numbers_opt'] === 1 && isset($counts[$value]))
                                                ? "<span class='badge badge-primary'>{$counts[$value]}</span>"
                                                : '';

                                            return "<button id='access-${value}-list${linked_id}' 
                                                            type='button' 
                                                            class='btn btn-xs ${btn_class} facet-item${hidden_class}'
                                                            data-list-id='${linked_id}'
                                                            data-facet='accesses'>
                                                        <input id='access-${value}-list${linked_id}-i' 
                                                            name='lists[${linked_id}][accesses][]' 
                                                            value='${value}' 
                                                            form='${formId}' 
                                                            type='hidden' 
                                                            ${disabled}/>
                                                        ${label} ${badge_number}
                                                    </button>";
                                        }
                                    ]
                                );
                                echo $renderFacetToggle(count($result['facets']['accesses']['options']));
                            endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($element_config['Work type'])): ?>
                        <div class="facet-row">
                            <div class="facet-header grey-text">
                                <i class="fas fa-cube" aria-hidden="true" title="Work types"></i> 
                                <strong>Work type</strong>
                                <?= (! empty($selected_types))
                                    ? ' <button type="button" class="btn btn-xs" onclick="clearFacet(' . $linked_id . ', \'types\')">clear <i role="button" class="fa-solid fa-xmark"></i></button>'
                                    : '' ?>
                                <br/>
                            </div>

                            <?php if (empty($result['facets']['types']['counts'])): ?>
                                <span id="types-facet-items-<?= $linked_id ?>">-</span>
                            <?php else:
                                $counts = $result['facets']['types']['counts'];
                                echo Html::checkboxList(
                                    "lists[${linked_id}][types]",
                                    $selected_types,
                                    $result['facets']['types']['options'],
                                    [
                                        'id' => "type-facet-items-${linked_id}",
                                        'style' => ['display' => 'inline'],
                                        'item' => function ($index, $label, $name, $checked, $value) use ($counts, $formId, $element_config, $linked_id, $facetPreviewLimit) {
                                            $btn_class = ($checked) ? 'btn-success' : 'btn-default';
                                            $disabled = ($checked) ? '' : 'disabled=disabled';
                                            $label = $label['name'];
                                            $hidden_class = ($index >= $facetPreviewLimit && ! $checked) ? ' facet-item-hidden' : '';
                                            $badge_number = ($element_config['Work type']['numbers_opt'] === 1 && isset($counts[$value]))
                                                ? "<span class='badge badge-primary'>{$counts[$value]}</span>"
                                                : '';

                                            return "<button id='type-${value}-list${linked_id}' 
                                                            type='button' 
                                                            class='btn btn-xs ${btn_class} facet-item${hidden_class}'
                                                            data-list-id='${linked_id}'
                                                            data-facet='types'>
                                                        <input id='type-${value}-list${linked_id}-i' 
                                                            name='lists[${linked_id}][types][]' 
                                                            value='${value}' 
                                                            form='${formId}' 
                                                            type='hidden' 
                                                            ${disabled}/>
                                                        ${label} ${badge_number}
                                                    </button>";
                                        }
                                    ]
                                );
                                echo $renderFacetToggle(count($result['facets']['types']['options']));
                            endif; ?>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>

    </div>

    <?php
    // Radar chart modals (Topics, Roles): the chart is drawn when the modal has opened
    // (js/chartjs_radar.js, render_radar_chart_in_modal), so it animates in.
    $radarCharts = [];

    if (isset($element_config['Topics']) && $element_config['Topics']['visualize_opt'] === 1) {
        $radarCharts[] = [
            'modal' => $topicsModalId,
            'title' => 'Topics Radar Chart',
            'counts' => $result['facets']['topics']['counts'] ?? [],
            'labels' => $result['facets']['topics']['options'] ?? [],
            'split' => 'words',
        ];
    }

    if (isset($element_config['Roles']) && $element_config['Roles']['visualize_opt'] === 1) {
        $radarCharts[] = [
            'modal' => $rolesModalId,
            'title' => 'Contribution Roles Radar Chart',
            'counts' => $result['facets']['roles']['counts'] ?? [],
            'labels' => $result['facets']['roles']['options'] ?? [],
            'split' => 'roles',
        ];
    }
    ?>
    <?php foreach ($radarCharts as $chart): ?>
        <?php
            $canvasId = 'chart-' . $chart['modal'];
            $counts = array_map('floatval', array_slice(array_values((array) $chart['counts']), 0, 10));
            $labels = array_map('strval', array_slice(array_values((array) $chart['labels']), 0, 10));

            Modal::begin([
                'options' => ['class' => 'modal fade radar-chart-modal', 'id' => $chart['modal']],
                'header' => '<h4>' . Html::encode($chart['title']) . '</h4>',
                'size' => 'modal-md',
            ]);
        ?>
            <div>
                <div class="radar-container">
                    <canvas id="<?= Html::encode($canvasId) ?>"></canvas>
                </div>
                <script>
                    (function () {
                        var labels = <?= Json::htmlEncode($labels) ?>.map(function (item) {
                            <?php if ($chart['split'] === 'roles'): ?>
                            return item.split(/\b(?=\w{1,2}|\w+\-|\w+\b)/);
                            <?php else: ?>
                            return item.split(' ');
                            <?php endif; ?>
                        });
                        render_radar_chart_in_modal(<?= Json::htmlEncode($chart['modal']) ?>, <?= Json::htmlEncode($canvasId) ?>, <?= Json::htmlEncode($counts) ?>, labels);
                    })();
                </script>
            </div>
        <?php Modal::end(); ?>
    <?php endforeach; ?>

</div>

