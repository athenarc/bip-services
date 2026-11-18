<?php

/**
 * Inactive-periods dialog of the Gap-adjusted Academic Age indicator
 * ('Fair Academic Age' is its former name, still matched for older data).
 * Shared by the verbose (indicators_item.php) and compact (indicators_item_compact.php)
 * views; the caller's line provides the indentation of the first line.
 *
 * @var array $element_config per-indicator config entries
 * @var bool $edit_perm
 * @var array $rag_data
 */

use kartik\date\DatePicker;
use yii\bootstrap\Modal;
use yii\helpers\Html;

?>
<?php
        $has_gap_adjusted_academic_age = false;

        foreach ($element_config as $config) {
            // Skip _margins key
            if (! isset($config['indicator'])) {
                continue;
            }

            if (in_array(($config['indicator']['name'] ?? ''), ['Fair Academic Age', 'Gap-adjusted Academic Age'], true)) {
                $has_gap_adjusted_academic_age = true;
                break;
            }
        }
        ?>
        <?php if ($has_gap_adjusted_academic_age): ?>
            <?php
                Modal::begin([
                    'header' => '<h4>Gap-adjusted Academic Age</h4><p>Gap-adjusted academic age takes into account parental leave, career changes and other inactive periods in your academic career. You can specify such periods using this form, and your gap-adjusted academic age will be revised accordingly.</p>',
                    'options' => ['class' => 'modal fade ' . (($edit_perm) ? 'edit_perm' : ''), 'id' => 'academic-age-datepicker-modal'],
                    'size' => 'modal-lg',
                ]);
            ?>
                <table class="table table-striped">
                    <thead>
                        <tr><th style = "border-bottom:none" colspan="3">Inactive Periods:</th></tr>
                        <?php
                            $style_no_rag_dates = (! empty($rag_data)) ? 'display:none' : '';
                        ?>
                        <tr ><th id = "no-rag-dates" colspan="3" style="text-align:center;border:none;font-weight:unset; <?=$style_no_rag_dates ?>">No inactive periods have been determined</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rag_data as $rag_row) {  ?>
                            <tr id="<?= Html::encode('rag_' . $rag_row['id']) ?>">
                                <td class = "col-xs-5" >
                                    <?= Html::encode($rag_row['description']) ?>
                                </td>
                                <td class = "col-xs-5" >
                                    <?= Html::encode($rag_row['start_date']) ?> to <?= Html::encode($rag_row['end_date']) ?>
                                </td>
                                <?php if ($edit_perm): ?>
                                    <td class = "col-xs-1 text-right" >
                                        <button type="button" class="rag-delete btn btn-xs"><i role="button" class="fa-solid fa-xmark"></i></button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <?php if ($edit_perm): ?>
                    <form id = "Rag-form" autocomplete="off" style = "margin: 20px 0px">
                        <div class = "row" >
                            <div class="form-group bip-focus col-md-5">
                                <label for="RAG-Description">Reason:</label>
                                <select class="form-control" id="RAG-Description" name="Rag_Description">
                                    <option value= "Parental Leave">Parental Leave</option>
                                    <option value= "Long-term Illness">Long-term Illness</option>
                                    <option value = "Career Change">Career Change</option>
                                    <option value = "National Service">National Service</option>
                                    <option value= "Other">Other</option>
                                    <option value= "I do not want to determine">I do not want to determine</option>
                                </select>
                            </div>

                            <div class="form-group bip-focus col-md-7">
                                <label class="form-label">Time Ranges:</label>
                                <?= DatePicker::widget([
                                    // 'size' => 'md',
                                    'type' => DatePicker::TYPE_RANGE,
                                    'name' => 'from_date',
                                    'options' => [
                                        'class' => ['clear-readonly'],
                                        'placeholder' => 'Start date',
                                        'required' => '',
                                        'readonly' => ''],
                                    'name2' => 'to_date',
                                    'options2' => [
                                        'class' => ['clear-readonly'],
                                        'placeholder' => 'End date',
                                        'required' => '',
                                        'readonly' => '', ],
                                    'pluginOptions' => [
                                        'autoclose' => true,
                                        'format' => 'yyyy-mm-dd'
                                    ]
                                ]); ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-success" style="outline: none;">Add</button>
                            <button type="reset" class="btn btn-default" style="outline: none;">Reset</button>
                        </div>

                    </form>
                <?php endif; ?>
            <?php
                Modal::end();
            ?>
        <?php endif; ?>
