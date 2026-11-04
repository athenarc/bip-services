<?php
/**
 * Single-topic evolution charts for the Finder modal.
 * Chart.js + chartjs_bar_plot.js are registered on the Finder page (index).
 */

$years = json_encode(array_keys($count_per_year));
$counts = json_encode(array_values($count_per_year));
$citation_per_year = json_encode(array_values($citation_per_year));
?>

<div style="margin-bottom: 20px;">
    <h4 class="grey-text" style="margin-bottom: 10px;">Number of research products per year</h4>
    <div style="position:relative; height:100%; width:100%">
        <canvas id="topic-evolution-bar-plot"></canvas>
    </div>
</div>
<div style="margin-bottom: 20px;">
    <h4 class="grey-text" style="margin-bottom: 10px;">Citation count per year</h4>
    <div style="position:relative; height:100%; width:100%">
        <canvas id="citations-per-year-bar-plot"></canvas>
    </div>
</div>

<script>
    render_bar_plot('topic-evolution-bar-plot', <?= $years ?>, <?= $counts ?>, 'Number of research products', 'Number of research products', 'Publication year');
    render_bar_plot('citations-per-year-bar-plot', <?= $years ?>, <?= $citation_per_year ?>, 'Citation count', 'Citation count', 'Publication year');
</script>
