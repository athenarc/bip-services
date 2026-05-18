<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var yii\web\View $this */
/* @var app\models\Indicators $indicatorModel */

$this->title = $indicatorModel->name;
\yii\web\YiiAsset::register($this);

?>
<div class="indicators-view">

    <?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb breadcrumb-admin">
            <li class="breadcrumb-item">Indicators</li>
            <li class="breadcrumb-item"><?= Html::encode($this->title) ?></li>
            <li class="breadcrumb-item active">view</li>
        </ol>
    </nav>

    <p>
        <?= Html::a('<i class="fa fa-arrow-left"></i> Back', ['admin-indicators'], ['class' => 'btn btn-default']) ?>
        <?= Html::a('<i class="fa-solid fa-pen-to-square"></i> Update', ['update-indicator', 'id' => $indicatorModel->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('<i class="fa-solid fa-trash-can"></i> Delete', ['delete-indicator', 'id' => $indicatorModel->id], [
            'class' => 'btn btn-danger pull-right',
            'data' => [
                'confirm' => 'Are you sure you want to delete this item?',
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $indicatorModel,
        'attributes' => [
            // 'id',
            'name',
            'level',
            'semantics',
            'intuition:html',
            'parameters:html',
            'calculation:html',
            'limitations:html',
            'availability:html',
            'code:html',
            'references:html',
        ],
    ]) ?>

</div>
