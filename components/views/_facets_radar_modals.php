<?php

/**
 * Radar chart modals (Topics, Roles) of a Facets element, shared by the body box
 * (facets_item.php) and the sidebar panel (facets_sidebar.php).
 *
 * @var yii\web\View $this
 * @var array $element_config
 * @var array $result linked contributions list (with ['facets'])
 * @var string $topicsModalId
 * @var string $rolesModalId
 */

use yii\bootstrap\Modal;
use yii\helpers\Html;
use yii\helpers\Json;

$this->registerCssFile('@web/css/radar-chart-modal.css');
?>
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
