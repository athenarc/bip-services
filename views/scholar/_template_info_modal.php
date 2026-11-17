<?php

/**
 * Template details modal (opened from the profile toolbar "Template info" button).
 *
 * @var yii\web\View $this
 * @var app\models\Templates $template
 */

use yii\bootstrap\Modal;
use yii\helpers\Html;

$language = ! empty($template->language)
    ? Html::encode(Yii::$app->params['languages'][$template->language] ?? $template->language)
    : 'Not available';
$description = ! empty($template->description)
    ? Yii::$app->formatter->asHtml($template->description)
    : 'Not available';

Modal::begin([
    'options' => ['class' => 'modal fade', 'id' => 'templateInfoModal'],
    'header' => '<h4>' . Html::encode($template->name) . '</h4>',
    'size' => 'modal-md',
]);
?>
    <p><strong>Language:</strong> <?= $language ?></p>
    <p><strong>Description:</strong> <?= $description ?></p>
<?php Modal::end(); ?>
