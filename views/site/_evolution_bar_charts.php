<?php
/**
 * Shared yearly count + citation bar charts for Finder evolution modals.
 * Chart.js + chartjs_bar_plot.js are registered on the Finder page (index).
 *
 * @var array $count_per_year
 * @var array $citation_per_year
 * @var string $count_canvas_id
 * @var string $citation_canvas_id
 */
$years = json_encode(array_map('strval', array_keys($count_per_year)));
$counts = json_encode(array_map('intval', array_values($count_per_year)));
$citations = json_encode(array_map(static function ($v) {
    return (float) $v;
}, array_values($citation_per_year)));
?>

<div style="margin-bottom: 20px;">
    <h4 class="grey-text" style="margin-bottom: 10px;">Number of research products per year</h4>
    <div style="position:relative; height:400px; width:100%">
        <canvas id="<?= htmlspecialchars($count_canvas_id, ENT_QUOTES) ?>"></canvas>
    </div>
</div>
<div style="margin-bottom: 20px;">
    <h4 class="grey-text" style="margin-bottom: 10px;">Citation count per year</h4>
    <div style="position:relative; height:400px; width:100%">
        <canvas id="<?= htmlspecialchars($citation_canvas_id, ENT_QUOTES) ?>"></canvas>
    </div>
</div>

<script>
    render_bar_plot(<?= json_encode($count_canvas_id) ?>, <?= $years ?>, <?= $counts ?>, 'Number of research products', 'Number of research products', 'Publication year');
    render_bar_plot(<?= json_encode($citation_canvas_id) ?>, <?= $years ?>, <?= $citations ?>, 'Citation count', 'Citation count', 'Publication year');
</script>
