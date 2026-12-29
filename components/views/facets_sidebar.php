<?php

/**
 * A Facets element placed in the profile sidebar: a collapsible filters panel that
 * looks like the Library "Filters" panel (styles: css/sidebar-facets.css), titled with
 * the element's name. The body styling options (numbers, background, margins) do not
 * apply here; counts are always shown. Filtering uses the profile's per-list fields
 * (lists[<listId>][<facet>][]) and js/scholar-readings.js, like the body box.
 *
 * @var yii\web\View $this
 * @var array $element_config
 * @var array $result linked contributions list (with ['facets'])
 * @var array $selected_per_list
 * @var string $formId
 * @var int $facet_element_id
 * @var string $panel_title
 * @var string $panel_key collapse key (js/library-sidebar-toggle.js)
 */

use yii\helpers\Html;

$this->registerCssFile('@web/css/sidebar-facets.css');

$linked_id = null;

foreach ($element_config as $section) {
    if (is_array($section) && isset($section['linked_contribution_element_id'])) {
        $linked_id = $section['linked_contribution_element_id'];
        break;
    }
}

$elementId = (int) $facet_element_id;
$panelId = 'scholar-facets-panel-' . $elementId;
$selected = $selected_per_list[$linked_id] ?? [];
$previewLimit = 6;
$softwareRoleIds = array_map('strval', array_keys(Yii::$app->params['involvement_fields']['software'] ?? []));

// Facet types of this element, in the body box's order.
$sections = [];

if (isset($element_config['Topics'])) {
    $sections[] = [
        'field' => 'topics', 'prefix' => 'topic', 'title' => 'Topics', 'icon' => 'fa-solid fa-atom',
        'info' => "<div>Topics are the research themes that works are about. In particular, we use OpenAlex Topics, i.e., the fourth and most specific level of the OpenAlex topic hierarchy (domain, field, subfield, topic). <a target='_blank' class='green-bip' href='https://docs.openalex.org/api-entities/topics'><br/>see more <i class='fa fa-external-link-square' aria-hidden='true'></i></a></div>",
        'chart' => $element_config['Topics']['visualize_opt'] === 1 ? 'topics-stats-modal-' . $elementId : null,
    ];
}

if (isset($element_config['Roles'])) {
    $sections[] = [
        'field' => 'roles', 'prefix' => 'role', 'title' => 'Contribution roles', 'icon' => 'fa-solid fa-briefcase',
        'info' => "<div>Describes the specific nature of the researcher's contribution to the research work.</div>",
        'chart' => $element_config['Roles']['visualize_opt'] === 1 ? 'credit-stats-modal-' . $elementId : null,
    ];
}

if (isset($element_config['Availability'])) {
    $sections[] = ['field' => 'accesses', 'prefix' => 'access', 'title' => 'Availability', 'icon' => 'fa-solid fa-lock-open', 'info' => null, 'chart' => null];
}

if (isset($element_config['Work type'])) {
    $sections[] = ['field' => 'types', 'prefix' => 'type', 'title' => 'Work type', 'icon' => 'fa-solid fa-cube', 'info' => null, 'chart' => null];
}

$activeCount = 0;

foreach ($sections as $section) {
    $activeCount += count((array) ($selected[$section['field']] ?? []));
}
$fieldsJson = Html::encode(json_encode(array_column($sections, 'field')));
?>
<div id="<?= $panelId ?>" class="library-panel scholar-sidebar-panel scholar-facets-panel">
    <div class="facets-panel-header library-panel-header">
        <h5 class="facets-panel-title">
            <button type="button"
                    class="library-panel-toggle"
                    data-library-panel="<?= Html::encode($panel_key) ?>"
                    data-library-label="<?= Html::encode(mb_strtolower($panel_title)) ?>"
                    aria-controls="<?= $panelId ?>-body"
                    aria-expanded="true">
                <i class="fa-solid fa-filter main-icon library-panel-icon" aria-hidden="true"></i>
                <span class="library-panel-title"><?= Html::encode($panel_title) ?></span>
                <?php if ($activeCount > 0): ?>
                    <span class="library-panel-badge" title="<?= $activeCount ?> active filter(s)"><?= $activeCount ?></span>
                <?php endif; ?>
                <i class="fa-solid fa-chevron-down library-panel-chevron" aria-hidden="true"></i>
            </button>
        </h5>
        <?php if ($activeCount > 0): ?>
            <button type="button"
                    class="btn btn-xs facets-clear-all-btn"
                    onclick="clearAllListFacets(<?= (int) $linked_id ?>, <?= $fieldsJson ?>);"
                    title="Clear all active filters">
                Clear all <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        <?php endif; ?>
    </div>

    <div class="library-panel-body" id="<?= $panelId ?>-body">
        <?php if ($linked_id === null || empty($result)): ?>
            <span class="empty-facet-msg text-muted">The linked list of works is not available.</span>
        <?php else: ?>
            <?php foreach ($sections as $section): ?>
                <?php
                    $field = $section['field'];
                    $facetData = $result['facets'][$field] ?? [];
                    $options = $facetData['options'] ?? [];
                    $counts = $facetData['counts'] ?? [];
                    $selectedValues = array_map('strval', (array) ($selected[$field] ?? []));
                    $containerId = $section['prefix'] . '-facet-items-f' . $elementId;
                ?>
                <div class="facet-row facet-row-<?= Html::encode($field) ?>">
                    <div class="facet-header">
                        <span class="facet-header-title">
                            <i class="<?= Html::encode($section['icon']) ?> main-icon" aria-hidden="true"></i>
                            <strong><?= Html::encode($section['title']) ?></strong>
                            <?php if ($section['info'] !== null): ?>
                                <span role="button" data-toggle="popover" data-placement="auto"
                                      title="<?= Html::encode('<b>' . $section['title'] . '</b>') ?>"
                                      data-content="<?= Html::encode($section['info']) ?>">
                                    <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                                </span>
                            <?php endif; ?>
                            <?php if ($section['chart'] !== null && ! empty($counts)): ?>
                                <i class="fa-solid fa-chart-pie main-green viz-btn" role="button" tabindex="0"
                                   title="Show <?= Html::encode(mb_strtolower($section['title'])) ?> chart"
                                   aria-label="Show <?= Html::encode(mb_strtolower($section['title'])) ?> chart"
                                   data-toggle="modal" data-target="#<?= Html::encode($section['chart']) ?>"></i>
                            <?php endif; ?>
                        </span>
                        <?php if (! empty($selectedValues)): ?>
                            <button type="button" class="btn btn-xs facet-clear-btn"
                                    onclick="clearFacet(<?= (int) $linked_id ?>, '<?= Html::encode($field) ?>')"
                                    title="Clear filter">clear <i role="button" class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        <?php endif; ?>
                    </div>

                    <div id="<?= Html::encode($containerId) ?>" class="facet-items-list">
                        <?php if (empty($options) || empty($counts)): ?>
                            <span class="empty-facet-msg text-muted">-</span>
                        <?php else: ?>
                            <?php $index = 0; ?>
                            <?php foreach ($options as $value => $option): ?>
                                <?php
                                    $value = (string) $value;
                                    $label = is_array($option) ? ($option['name'] ?? $value) : (string) $option;
                                    $isChecked = in_array($value, $selectedValues, true);
                                    $itemId = $section['prefix'] . '-' . $value . '-f' . $elementId;
                                    $hiddenClass = ($index >= $previewLimit && ! $isChecked) ? ' facet-item-hidden' : '';
                                    $isSoftwareRole = $field === 'roles' && in_array($value, $softwareRoleIds, true);
                                    $index++;
                                ?>
                                <div id="<?= Html::encode($itemId) ?>"
                                     class="facet-item <?= $isChecked ? 'btn-success is-checked' : 'btn-default' ?><?= $hiddenClass ?>"
                                     role="button" tabindex="0"
                                     data-facet="<?= Html::encode($field) ?>"
                                     data-list-id="<?= (int) $linked_id ?>"
                                     aria-pressed="<?= $isChecked ? 'true' : 'false' ?>">
                                    <div class="facet-checkbox-col">
                                        <input type="checkbox" class="facet-checkbox" <?= $isChecked ? 'checked' : '' ?> tabindex="-1" aria-hidden="true"/>
                                        <input id="<?= Html::encode($itemId) ?>-i"
                                               name="lists[<?= (int) $linked_id ?>][<?= Html::encode($field) ?>][]"
                                               value="<?= Html::encode($value) ?>"
                                               form="<?= Html::encode($formId) ?>"
                                               type="hidden" <?= $isChecked ? '' : 'disabled' ?>/>
                                    </div>
                                    <div class="facet-item-content">
                                        <span class="facet-item-label"><?php if ($isSoftwareRole): ?><i class="fa fa-code" aria-hidden="true" title="Software contribution role"></i>&#160;<?php endif; ?><?= Html::encode($label) ?></span>
                                        <span class="facet-item-count"><?= (int) ($counts[$value] ?? 0) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php if (count($options) > $previewLimit): ?>
                        <div class="facet-toggle-row">
                            <button type="button" class="btn btn-link btn-xs js-facet-see-more facet-see-more-link green-bip"
                                    aria-expanded="false"
                                    data-facet-name="<?= Html::encode(mb_strtolower($section['title'])) ?>">Show all <?= Html::encode(mb_strtolower($section['title'])) ?></button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?= $this->render('_facets_radar_modals', [
    'element_config' => $element_config,
    'result' => $result,
    'topicsModalId' => 'topics-stats-modal-' . $elementId,
    'rolesModalId' => 'credit-stats-modal-' . $elementId,
]) ?>
