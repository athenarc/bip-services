<?php

use yii\helpers\Url;

?>
<?php
    $this->registerCssFile('@web/css/profile-backgrounds.css');
    $this->registerCssFile('@web/css/profile-indicators.css');
    $this->registerCssFile('@web/css/apicuron-prs-popover.css', ['depends' => [\yii\bootstrap\BootstrapAsset::className()]]);

    /**
     * Verbose view: one coloured box per indicator category.
     * Values come from IndicatorsItem::buildItems() ($items); this turns one item
     * into the HTML fragments of this view. Hidden indicators ($grey) are greyed out.
     */
    $legacyParts = function (string $name, bool $grey) use ($items, $edit_perm) {
        $item = $items[$name] ?? ['value' => null, 'exponent' => null, 'unit' => null, 'note' => '', 'footer' => '', 'rag' => false, 'icon' => null];
        $g = $grey ? ' grey-text' : '';
        $span = '';

        if ($item['exponent'] !== null) {
            $span = "<span class='indicator{$g}'>" . $item['exponent'] . '</span>';
        } elseif ($item['unit'] === '%') {
            $span = "<span class='indicator{$g}'><small>%</small></span>";
        }

        return [
            'data_target' => $item['value'],
            'data_target_span' => $span,
            'popup_span' => $item['note'],
            'popup_footer' => $item['footer'] ?? '',
            'icon' => $item['icon'] ? "<i class='{$item['icon']}{$g}' aria-hidden='true'></i>" : '',
            'custom_logic' => $item['rag']
                ? '<span role="button" data-toggle="modal" data-target="#academic-age-datepicker-modal"><i class="fa-solid ' . ($edit_perm ? 'fa-pen-to-square' : 'fa-eye') . ' fa-xs' . $g . '"></i></span>'
                : '',
        ];
    };

    $indicator_semantics = [];
    $indicator_status = [];

    foreach ($element_config as $key => $config) {
        // Skip the _margins key
        if ($key === '_margins') {
            continue;
        }
        $indicator_semantics[] = $config['indicator']['semantics'];
        $indicator_status[] = $config['status'];
        $semantics_order[] = $config['semantics_order'];
    }

    // Reorder the array by 'indicator_order'
    uasort($element_config, function ($a, $b) {
        // Skip _margins when sorting
        if (isset($a['indicator'])) {
            return $a['indicator_order'] <=> $b['indicator_order'];
        }

        return 0;
    });

    array_multisort($semantics_order, SORT_ASC, $indicator_semantics);
    $indicator_semantics = array_unique($indicator_semantics);

    // Filter out semantics groups with no "Enabled" indicators
    $filtered_semantics = [];

    foreach ($indicator_semantics as $i_sem) {
        $hasVisibleIndicators = false;

        foreach ($element_config as $indicator_item) {
            // Skip _margins key
            if (! isset($indicator_item['indicator'])) {
                continue;
            }

            if ($indicator_item['indicator']['semantics'] == $i_sem && $indicator_item['status'] != 'Disabled') {
                $hasVisibleIndicators = true;
                break;
            }
        }

        if ($hasVisibleIndicators) {
            $filtered_semantics[] = $i_sem;
        }
    }
?>

<?php if (count($filtered_semantics) != 0): ?>
    <div class="row">
        <div class="col-xs-12 text-center" >
            <div class="well profile<?= $background_class ? ' ' . $background_class : '' ?>" style="padding-top: 25px;">
                <?php foreach ($filtered_semantics as $i_sem): ?>
                    <div class="col-md-3 col-xs-12">
                        <div id="<?= strtolower(str_replace(' ', '-', $i_sem)) ?>-indicators" class="inner-well well indicators-panel">
                            <span class="legend"><?= $i_sem ?> Indicators</span>
                            
                            <?php
                                $hasHiddenIndicators = false;

                                foreach ($element_config as $indicator_item):
                                    // Skip _margins key
                                    if (! isset($indicator_item['indicator'])) {
                                        continue;
                                    }

                                    if ($indicator_item['indicator']['semantics'] == $i_sem):
                                        if ($indicator_item['status'] != 'Hidden'): ?>
                                            <?php if ($indicator_item['status'] != 'Disabled'): ?>
                                                <div class="col-md-6 col-xs-12 indicator-div" 
                                                     data-value="<?= $indicator_item['indicator']['name'] ?>"
                                                     id=<?=strtolower(str_replace(' ', '-', $indicator_item['indicator']['name'])) ?>>

                                                    <?php
                                                        ['data_target' => $data_target, 'data_target_span' => $data_target_span, 'popup_span' => $popup_span, 'popup_footer' => $popup_footer, 'icon' => $icon, 'custom_logic' => $custom_logic] = $legacyParts($indicator_item['indicator']['name'], false);
                                                    ?>

                                                    <span class="indicator animate-indicator" 
                                                          data-target="<?= $data_target ?>">
                                                          <?= ($data_target === null) ? '-' : 0 ?>
                                                    </span><?= $data_target_span; ?>
                                                    <p>
                                                        <small>
                                                            <span role="button" 
                                                                  data-toggle="popover" 
                                                                  data-placement="auto" 
                                                                  title="<b> <?= $indicator_item['indicator']['name'] ?></b>" 
                                                                  data-content="
                                                                    <?= $popup_span; ?>  
                                                                    <div>
                                                                        <span class='green-bip'>Intuition:</span> <?= $indicators[$i_sem][$indicator_item['indicator']['name']] ?> <a target='_blank' class='green-bip' href='<?= Url::toRoute(['site/indicators', '#' => str_replace(' ', '_', $indicator_item['indicator']['name'])]);?>'> <i class='fa fa-external-link-square' aria-hidden='true'></i></a>
                                                                    </div>
                                                                    <?= $popup_footer; ?>"> 
                                                                <?= $icon; ?> <?= str_replace('number of', '', strtolower($indicator_item['indicator']['name'])) ?> 
                                                            </span>
                                                        </small><?= $custom_logic ?>
                                                    </p>
                                                </div>
                                            <?php endif ?>
                                        <?php else: ?>
                                            <?php $hasHiddenIndicators = true; ?>
                                            <div class="col-md-6 col-xs-12 indicator-div hidden-indicator" style="display: none;"
                                                 data-value="<?= $indicator_item['indicator']['name'] ?>"
                                                 id="<?= strtolower(str_replace(' ', '-', $indicator_item['indicator']['name'])) ?>">

                                                <?php
                                                    ['data_target' => $data_target, 'data_target_span' => $data_target_span, 'popup_span' => $popup_span, 'popup_footer' => $popup_footer, 'icon' => $icon, 'custom_logic' => $custom_logic] = $legacyParts($indicator_item['indicator']['name'], true);
                                                ?>
                                                    
                                                <span class="indicator grey-text" data-target="<?= $data_target ?>"><?= ($data_target === null || $data_target === '-') ? '-' : $data_target ?></span><?= $data_target_span; ?>
                                                <p>
                                                    <small>
                                                        <span role="button" 
                                                                data-toggle="popover" 
                                                                data-placement="auto" 
                                                                title="<b> <?= $indicator_item['indicator']['name'] ?></b>" 
                                                                data-content="
                                                                <?= $popup_span; ?>  
                                                                <div>
                                                                    <span class='green-bip'>Intuition:</span> <?= $indicators[$i_sem][$indicator_item['indicator']['name']] ?> <a target='_blank' class='green-bip' href='<?= Url::toRoute(['site/indicators', '#' => str_replace(' ', '_', $indicator_item['indicator']['name'])]);?>'> <i class='fa fa-external-link-square' aria-hidden='true'></i></a>
                                                                </div>
                                                                <?= $popup_footer; ?>"> 
                                                                <?= $icon; ?> <span class="grey-text"><?= str_replace('number of', '', strtolower($indicator_item['indicator']['name'])) ?></span>
                                                        </span>
                                                    </small><?= $custom_logic ?>
                                                </p>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                
                                <?php if ($hasHiddenIndicators): ?>
                                    <div class="col-md-12 col-xs-12 text-center grey-text" style="margin-top: 10px; margin-bottom: 10px;">
                                        <small><a href="#" class="show-more grey-link" data-target="<?= strtolower(str_replace(' ', '-', $i_sem)) ?>-indicators">Show more</a></small>
                                        <small><a href="#" class="show-less grey-link" data-target="<?= strtolower(str_replace(' ', '-', $i_sem)) ?>-indicators" style="display: none;">Show less</a></small>
                                    </div>
                                <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="col-md-12 col-xs-12">
                    <?= $this->render('_indicators_notes', [
                        'missing_papers_num' => $missing_papers_num,
                        'show_missing_works' => $show_missing_works,
                        'current_cv_narrative' => $current_cv_narrative ?? null,
                    ]) ?>
                </div>
            </div>
        </div>

        <?= $this->render('_indicators_rag_modal', ['element_config' => $element_config, 'edit_perm' => $edit_perm, 'rag_data' => $rag_data]) ?>

    </div>
<?php endif ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.show-more').forEach(function(link) {
            link.addEventListener('click', function(event) {
                event.preventDefault();
                var target = this.getAttribute('data-target');
                document.querySelectorAll('#' + target + ' .hidden-indicator').forEach(function(hiddenIndicator) {
                    hiddenIndicator.style.display = 'block';
                });
                this.style.display = 'none';
                document.querySelector('.show-less[data-target="' + target + '"]').style.display = 'inline';
            });
        });

        document.querySelectorAll('.show-less').forEach(function(link) {
            link.addEventListener('click', function(event) {
                event.preventDefault();
                var target = this.getAttribute('data-target');
                document.querySelectorAll('#' + target + ' .hidden-indicator').forEach(function(hiddenIndicator) {
                    hiddenIndicator.style.display = 'none';
                });
                this.style.display = 'none';
                document.querySelector('.show-more[data-target="' + target + '"]').style.display = 'inline';
            });
        });
    });
</script>

