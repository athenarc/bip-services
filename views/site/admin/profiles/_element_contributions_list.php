<?php

/**
 * Element editor: "Contributions List" settings (rendered by create-update-element.php,
 * which passes all of its variables, including $form).
 *
 * @var yii\web\View $this
 * @var yii\widgets\ActiveForm $form
 * @var app\models\Elements $elementModel
 * @var int $template_id
 */

?>
<?php if ($elementModel->isNewRecord || $elementModel->type == 'Contributions List'): ?>
    <div id="element-type-Contributions-List" class="element-type-section">

        <!-- 1) Sort (kept outside the expandable pairs) -->
        <?= $form->field($elementContributionsModel, 'sort')->dropDownList(
                array_combine(
                    array_keys(Yii::$app->params['impact_fields']),
                    array_keys(Yii::$app->params['impact_fields'])
                )
            ) ?>

        <!-- Display Mode (between Sort and Show header) -->
        <?= $form->field($elementContributionsModel, 'compact_view')->dropDownList([
            'full' => 'Full',
            'compact' => 'Compact',
            'minimal' => 'Minimal'
        ]) ?>

        <!-- 2) Show header -->
        <?= $form->field($elementContributionsModel, 'show_header')
            ->checkbox(['class' => ['green-checkbox'], 'id' => 'elementcontributions-show_header'])
             ?>

        <!-- expands when 'Show header' is ticked -->
        <div id="contrib-heading-wrap">
            <?= $form->field($elementContributionsModel, 'heading_type', [
                'template' => '
                    <div class="form-group row">
                        <div class="col-sm-3 text-right">
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{label}:
                        </div>
                        <div class="col-sm-3">{input}</div>
                        {error}{hint}
                    </div>',
                'labelOptions' => ['class' => 'col-form-label'],
            ])->dropDownList(
                ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6'],
                ['prompt' => 'Select header size', 'id' => 'contrib-heading-size', 'class' => 'form-control']
            ) ?>
        </div>

        <!-- 3) Show pagination -->
        <?= $form->field($elementContributionsModel, 'show_pagination')
            ->checkbox(['class' => ['green-checkbox'], 'id' => 'elementcontributions-show_pagination'])
            ?>

        <!-- expands when 'Show pagination' is ticked -->
        <div id="contrib-pagesize-wrap">
            <?= $form->field($elementContributionsModel, 'page_size', [
                'template' => '
                    <div class="form-group row">
                        <div class="col-sm-3 text-right">
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{label}:
                        </div>
                        <div class="col-sm-3">{input}</div>
                        {error}{hint}
                    </div>',
                'labelOptions' => ['class' => 'col-form-label'],
            ])->textInput([
                'type' => 'number', 'class' => 'form-control',
                'min' => 1, 'step' => 1, 'placeholder' => 'Enter a positive integer',
                'id' => 'elementcontributions-page_size'
            ])->label('Page size') ?>
        </div>

        <!-- 4) Top-K (mutually exclusive with Researcher selection) -->
        <?= $form->field($elementContributionsModel, 'top_k_toggle')
            ->checkbox(['class' => ['green-checkbox'], 'id' => 'contrib-use-topk'])
            ?>

        <!-- expands when 'Top-K' is ticked -->
        <div id="contrib-topk-wrap">
            <?= $form->field($elementContributionsModel, 'top_k', [
                'template' => '
                    <div class="form-group row">
                        <div class="col-sm-3 text-right">
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{label}:
                        </div>
                        <div class="col-sm-3">{input}</div>
                        {error}{hint}
                    </div>',
                'labelOptions' => ['class' => 'col-form-label'],
            ])->textInput([
                'type' => 'number', 'class' => 'form-control',
                'min' => 1, 'step' => 1, 'placeholder' => 'Enter a positive integer',
                'id' => 'elementcontributions-top_k'
            ])->label('K') ?>
        </div>

        <!-- 5) Researcher selection (mutually exclusive with Top-K) -->
        <?= $form->field($elementContributionsModel, 'user_defined')
            ->checkbox(['class' => ['green-checkbox'], 'id' => 'contrib-user-defined'])
            ?>

        <!-- expands when 'Researcher selection' is ticked -->
        <div id="user-defined-max-wrap">
            <?= $form->field($elementContributionsModel, 'user_defined_max', [
                'template' => '
                    <div class="form-group row">
                        <div class="col-sm-3 text-right">
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{label}:
                        </div>
                        <div class="col-sm-3">{input}</div>
                        {error}{hint}
                    </div>',
                'labelOptions' => ['class' => 'col-form-label'],
            ])->input('number', [
                'min' => 0,
                'placeholder' => 'Unlimited if empty',
                'id' => 'contrib-user-defined-max',
                'class' => 'form-control'
            ])->label('Max selection') ?>
        </div>

        <!-- 6) Show missing papers -->
        <?= $form->field($elementContributionsModel, 'show_missing_papers')
            ->checkbox(['class' => ['green-checkbox'], 'id' => 'elementcontributions-show_missing_papers'])
            ?>

        <!-- 7) Enable AI results summarization -->
        <?= $form->field($elementContributionsModel, 'enable_summary')
            ->checkbox(['class' => ['green-checkbox'], 'id' => 'elementcontributions-enable_summary']) ?>

        <!-- 8) APICURON PR counts on software items -->
        <?= $form->field($elementContributionsModel, 'show_apicuron_data')
            ->checkbox(['class' => ['green-checkbox'], 'id' => 'elementcontributions-show_apicuron_data'])
            ->hint('For software works, show the researcher\'s APICURON data (e.g. pull-request counts) below annotations.') ?>

        <!-- 9) Pre-applied filters -->
        <?php
        // Build checkbox label arrays from params
        $openness = Yii::$app->params['openness'] ?? [];
        $workTypes = Yii::$app->params['work_types'] ?? [];

        $opennessOptions = [];

        foreach ($openness as $k => $def) {
            // keys: '1','0',''  ('' means Unknown)
            $opennessOptions[(string) $k] = $def['name'];
        }

        $workTypeOptions = [];

        foreach ($workTypes as $k => $def) {
            // keys: '0','1','2','3'
            $workTypeOptions[(string) $k] = $def['name'];
        }
        ?>

        <div class="panel panel-default" style="margin-top: 20px;">
        <div class="panel-heading">
            <strong>Pre-applied filters</strong>
        </div>
        <div class="panel-body">
            <div class="row">
            <div class="col-sm-6">
                <label class="control-label">Availability</label>
                <?= $form->field($elementContributionsModel, 'filters_accesses')
                    ->checkboxList(
                        $opennessOptions,
                        [
                            'separator' => '<br>',
                            'itemOptions' => ['class' => 'green-checkbox'],
                        ]
                    )->label(false) ?>
            </div>
            <div class="col-sm-6">
                <label class="control-label">Work type</label>
                <?= $form->field($elementContributionsModel, 'filters_types')
                    ->checkboxList(
                        $workTypeOptions,
                        [
                            'separator' => '<br>',
                            'itemOptions' => ['class' => 'green-checkbox'],
                        ]
                    )->label(false) ?>
            </div>
            </div>
        </div>
        </div>

        <!-- 8) Margin settings -->
        <div class="panel panel-default" style="margin-top: 20px;">
        <div class="panel-heading">
            <strong>Margins</strong>
        </div>
        <div class="panel-body">
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementContributionsModel, 'margin_top')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementContributionsModel, 'margin_right')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementContributionsModel, 'margin_bottom')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementContributionsModel, 'margin_left')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
        </div>
        </div>

    </div>
<?php endif ?>
