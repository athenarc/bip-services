<?php

/**
 * Ordering control for the Finder results header.
 *
 * @var \yii\widgets\ActiveForm $form
 * @var \app\models\SearchForm $model
 */
?>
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
