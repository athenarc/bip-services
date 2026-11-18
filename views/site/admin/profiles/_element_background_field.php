<?php

/**
 * Element editor: "Background colour" picker (colour swatches) for element types
 * shown in a box on the profile (Indicators, Facets).
 *
 * @var yii\web\View $this
 * @var yii\widgets\ActiveForm $form
 * @var yii\base\Model $model form model with a 'background' attribute
 * @var string $hint
 */

use app\models\Elements;
use yii\helpers\Html;

$this->registerCssFile('@web/css/profile-backgrounds.css');
?>
<?= $form->field($model, 'background')->radioList(
    Elements::BACKGROUNDS,
    [
        'class' => 'admin-swatch-choices',
        'item' => function ($index, $label, $name, $checked, $value) {
            return '<label class="admin-swatch-choice" title="' . Html::encode($label) . '">'
                . Html::radio($name, $checked, ['value' => $value, 'class' => 'admin-swatch-radio'])
                . '<span class="admin-swatch profile-bg-' . Html::encode($value) . '" aria-hidden="true"></span>'
                . '<span class="admin-swatch-label">' . Html::encode($label) . '</span>'
                . '</label>';
        },
    ]
)->hint($hint ?? 'A light background for the element on the profile.') ?>
