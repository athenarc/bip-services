<?php
/**
 * Annotation evolution charts for the Finder modal.
 */
echo $this->render('_evolution_bar_charts', [
    'count_per_year' => $count_per_year,
    'citation_per_year' => $citation_per_year,
    'count_canvas_id' => 'annotation-evolution-bar-plot',
    'citation_canvas_id' => 'citations-per-year-annotation-bar-plot',
]);
