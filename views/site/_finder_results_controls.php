<?php

/**
 * Ordering control for the Finder results header.
 *
 * @var \yii\widgets\ActiveForm $form
 * @var \app\models\SearchForm $model
 */
?>
<div class="finder-ordering-control">
    <i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true" title="Order by"></i>
    <?= $form->field($model, 'ordering', [
        'options' => ['class' => 'form-group finder-ordering-field'],
        'template' => '{input}',
    ])->dropdownList(
        [
            'popularity' => 'Popularity',
            'influence' => 'Influence',
            'citation_count' => 'Citation Count',
            'impulse' => 'Impulse',
            'year' => 'Year',
        ],
        [
            'onchange' => '$(this).closest(\'form\').submit()',
            'aria-label' => 'Order results by',
            'class' => 'form-control finder-ordering-select',
        ]
    ) ?>
</div>
