<?php

/*
 * Define the namespace of the widget
 */

namespace app\components;

/*
 * Includes
 */
use app\models\Apicuron;
use app\models\Elements;
use app\models\Indicators;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Url;

/*
 * The widget class
 */
class IndicatorsItem extends Widget {
    /*
     * Widget properties
     */

    public $edit_perm;

    public $works_num;

    public $missing_papers_num;

    public $facets_selected;

    public $show_missing_works = true;

    public $popular_works_count;

    public $influential_works_count;

    public $citations;

    public $popularity;

    public $influence;

    public $impulse;

    public $h_index;

    public $i10_index;

    public $academic_age;

    public $paper_min_year;

    public $responsible_academic_age;

    public $rag_data;

    public $papers_num;

    public $datasets_num;

    public $software_num;

    public $other_num;

    public $openness;

    public $for_print;

    public $current_cv_narrative;

    public $element_config;

    /** 'verbose' (coloured boxes per category) or 'compact' (icon + number chips); ignored for print. */
    public $display_mode;

    /** Background colour of the element's box (key of Elements::BACKGROUNDS); ignored for print. */
    public $background;

    /** Aggregated APICURON PR count for software in the linked contributions list. */
    public $apicuron_prs_total;

    /** Researcher ORCID for APICURON contributor links in indicator popovers. */
    public $apicuron_orcid;

    /**
     * Font Awesome 6 icons for the compact view, by indicator name.
     */
    public const ICONS = [
        'Popular Works' => 'fa-fire',
        'Influential Works' => 'fa-building-columns',
        'Citations' => 'fa-quote-left',
        'Aggregated Impulse' => 'fa-rocket',
        'Aggregated Popularity' => 'fa-arrow-trend-up',
        'Aggregated Influence' => 'fa-landmark',
        'h-index' => 'fa-h',
        'i10-index' => 'fa-i',
        'Number of Publications' => 'fa-file-lines',
        'Number of Datasets' => 'fa-database',
        'Number of Software' => 'fa-code',
        'Number of Other Works' => 'fa-shapes',
        'Software Pull Requests' => 'fa-code-pull-request',
        'Open Access Share' => 'fa-lock-open',
        'Open Access Works' => 'fa-lock-open',
        'Open Access Popular Works' => 'fa-lock-open',
        'Open Access Influential Works' => 'fa-lock-open',
        'Academic Age' => 'fa-hourglass-half',
        'Fair Academic Age' => 'fa-hourglass-half', // former name of Gap-adjusted Academic Age
        'Gap-adjusted Academic Age' => 'fa-hourglass-half',
    ];

    /**
     * Small badge drawn on the corner of the compact icon, to tell similar indicators apart:
     * a Font Awesome icon ('fa-…') or a short text.
     */
    public const ICON_BADGES = [
        'Open Access Popular Works' => 'fa-fire',
        'Open Access Influential Works' => 'fa-building-columns',
        'i10-index' => '10',
        'Fair Academic Age' => 'fa-scale-balanced', // former name of Gap-adjusted Academic Age
        'Gap-adjusted Academic Age' => 'fa-scale-balanced',
    ];

    /*
     * Widget initialisation a.k.a. setting widget properties
     */
    public function init() {
        parent::init();
    }

    /*
     * Running the widget
     */
    public function run() {
        $data = Indicators::find(['level' => 'Researcher'])
            ->select(['name', 'semantics', 'intuition'])
            ->all();

        $indicators = [];

        foreach ($data as $element) {
            if (! isset($indicators[$element['semantics']])) {
                $indicators[$element['semantics']] = [];
            }
            $indicators[$element['semantics']][$element['name']] = $element['intuition'];
        }

        // The element config also carries meta entries ('_margins', '_display_mode', '_background');
        // the views only get the per-indicator entries.
        $config = [];
        $displayMode = $this->display_mode ?? ($this->element_config['_display_mode'] ?? null);

        foreach ((array) $this->element_config as $key => $entry) {
            if (is_array($entry) && isset($entry['indicator'])) {
                $config[$key] = $entry;
            }
        }

        $data = [
            'indicators' => $indicators,
            'edit_perm' => $this->edit_perm,
            'works_num' => $this->works_num,
            'missing_papers_num' => $this->missing_papers_num,
            'facets_selected' => $this->facets_selected,
            'show_missing_works' => $this->show_missing_works,
            'popular_works_count' => $this->popular_works_count,
            'influential_works_count' => $this->influential_works_count,
            'citations' => $this->citations,
            'popularity' => $this->popularity,
            'influence' => $this->influence,
            'impulse' => $this->impulse,
            'h_index' => $this->h_index,
            'i10_index' => $this->i10_index,
            'academic_age' => $this->academic_age,
            'paper_min_year' => $this->paper_min_year,
            'responsible_academic_age' => $this->responsible_academic_age,
            'rag_data' => $this->rag_data,
            'papers_num' => $this->papers_num,
            'datasets_num' => $this->datasets_num,
            'software_num' => $this->software_num,
            'other_num' => $this->other_num,
            'openness' => $this->openness,
            'apicuron_prs_total' => $this->apicuron_prs_total,
            'current_cv_narrative' => $this->current_cv_narrative,
            'element_config' => $config,
            'items' => $this->buildItems($config),
            'display_mode' => $displayMode,
            // Extra classes for the element's box ('' = no colour).
            'background_class' => Elements::backgroundClass($this->background ?? ($this->element_config['_background'] ?? null)),
        ];

        if ($this->for_print) {
            return $this->render('pdf/indicators_item', $data);
        }

        if ($displayMode === 'compact') {
            return $this->render('indicators_item_compact', $data);
        }

        return $this->render('indicators_item', $data);
    }

    /**
     * Value and extras of every configured indicator, keyed by indicator name.
     * Shared by the verbose and the compact view.
     *
     * Each item: value (number, string, '-' or null), exponent (popularity/influence),
     * unit ('%' or null), note (extra popover HTML, e.g. the open-access coverage),
     * footer (HTML after intuition, e.g. APICURON contributor button),
     * rag (opens the inactive-periods dialog), icon (legacy icon of the verbose view).
     */
    public function buildItems(array $config): array {
        $works_num = $this->works_num;
        $openness = $this->openness;
        $oaUnknown = ($works_num == 0 || ($openness['known_papers'] ?? 0) == 0);
        $oaNote = '<div>' . ($works_num > 0 ? '<em>The access mode is known for ' . ($openness['known_papers'] ?? 0) . ' (out of ' . $works_num . ' in total) works.</em>' : '') . '</div>';
        $items = [];

        foreach ($config as $entry) {
            $name = $entry['indicator']['name'];
            $item = ['value' => null, 'exponent' => null, 'unit' => null, 'note' => '', 'footer' => '', 'rag' => false, 'icon' => null];

            switch ($name) {
                case 'Popular Works':
                    $item['value'] = $this->popular_works_count;
                    $item['icon'] = 'fa fa-fire';
                    break;
                case 'Influential Works':
                    $item['value'] = $this->influential_works_count;
                    $item['icon'] = 'fa fa-university';
                    break;
                case 'Citations':
                    $item['value'] = ($works_num == 0) ? '-' : $this->citations;
                    $item['icon'] = 'fa fa-quote-left';
                    break;
                case 'Aggregated Impulse':
                    $item['value'] = ($works_num == 0) ? '-' : $this->impulse;
                    $item['icon'] = 'fa fa-rocket';
                    break;
                case 'Aggregated Popularity':
                    $item['value'] = ($works_num == 0) ? '-' : $this->popularity['number'];
                    $item['exponent'] = ($works_num == 0) ? null : $this->popularity['exponent'];
                    break;
                case 'Aggregated Influence':
                    $item['value'] = ($works_num == 0) ? '-' : $this->influence['number'];
                    $item['exponent'] = ($works_num == 0) ? null : $this->influence['exponent'];
                    break;
                case 'h-index':
                    $item['value'] = $this->h_index;
                    break;
                case 'i10-index':
                    $item['value'] = $this->i10_index;
                    break;
                case 'Number of Publications':
                    $item['value'] = $this->papers_num;
                    break;
                case 'Number of Datasets':
                    $item['value'] = $this->datasets_num;
                    break;
                case 'Number of Software':
                    $item['value'] = $this->software_num;
                    break;
                case 'Number of Other Works':
                    $item['value'] = $this->other_num;
                    break;
                case 'Software Pull Requests':
                    $prTotal = (int) ($this->apicuron_prs_total ?? 0);
                    $item['value'] = $prTotal;
                    $item['icon'] = 'fa-solid fa-code-pull-request';
                    $item['note'] = '<div><em>Software pull requests of this researcher recorded in <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a>.</em></div>';
                    if ($prTotal === 0) {
                        $item['note'] .= '<div class="apicuron-prs-zero-warning">Those works may have no recorded pull requests, or they may not yet be tracked by APICURON. To ask for a specific resource to be tracked, contact APICURON support at <a href="mailto:info@apicuron.org" class="main-green">info@apicuron.org</a>.</div>';
                    }
                    // Same footer chrome as the software PR popover; Open goes to contributor profile.
                    $openUrl = Apicuron::contributorUrl($this->apicuron_orcid) ?: 'https://apicuron.org';
                    $logoUrl = Html::encode(Url::to('@web/img/apicuron-logo.png'));
                    $item['footer'] = '<div class="apicuron-prs-popover-footer">'
                        . '<div class="apicuron-prs-powered">'
                        . '<img src="' . $logoUrl . '" alt="" class="apicuron-prs-logo" width="18" height="18">'
                        . '<span>Powered by ' . Html::a('APICURON', 'https://apicuron.org', [
                            'target' => '_blank',
                            'rel' => 'noopener',
                            'class' => 'main-green',
                        ]) . '</span>'
                        . '</div>'
                        . Html::a(
                            'Open <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>',
                            $openUrl,
                            [
                                'target' => '_blank',
                                'rel' => 'noopener',
                                'class' => 'btn btn-default btn-xs apicuron-prs-popover-link',
                                'title' => 'View researcher on APICURON',
                            ]
                        )
                        . '</div>';
                    break;
                case 'Open Access Share':
                    $item['value'] = $oaUnknown ? '-' : $openness['open_percentage'];
                    $item['unit'] = $oaUnknown ? null : '%';
                    $item['note'] = $oaNote;
                    break;
                case 'Open Access Works':
                    $item['value'] = $oaUnknown ? '-' : $openness['open_papers'];
                    $item['note'] = $oaNote;
                    break;
                case 'Open Access Popular Works':
                    $item['value'] = $oaUnknown ? '-' : $openness['popular_open_papers'];
                    $item['note'] = $oaNote;
                    break;
                case 'Open Access Influential Works':
                    $item['value'] = $oaUnknown ? '-' : $openness['influential_open_papers'];
                    $item['note'] = $oaNote;
                    break;
                case 'Academic Age':
                    $item['value'] = (! empty($this->academic_age) || $this->academic_age === 0) ? $this->academic_age : '-';
                    break;
                case 'Fair Academic Age': // former name
                case 'Gap-adjusted Academic Age':
                    $item['value'] = (isset($this->responsible_academic_age) && (! empty($this->academic_age) || $this->academic_age === 0)) ? $this->responsible_academic_age : '-';
                    $item['rag'] = true;
                    break;
            }

            $items[$name] = $item;
        }

        return $items;
    }
}
