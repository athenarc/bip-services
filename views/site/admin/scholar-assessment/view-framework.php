<?php

use app\models\AssessmentProtocols;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;

/* @var yii\web\View $this */
/* @var app\models\AssessmentFrameworks $frameworkModel */
/* @var yii\data\ActiveDataProvider $dataProvider */
/* @var app\models\AssessmentProtocolsSearch $searchModel */

$this->title = $frameworkModel->name;
\yii\web\YiiAsset::register($this);

?>
<div class="assessment-frameworks-view">

    <?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Update', ['update-framework', 'id' => $frameworkModel->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Delete', ['delete-framework', 'id' => $frameworkModel->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Are you sure you want to delete this item?',
                'method' => 'post',
            ],
        ]) ?>
        <?= Html::a('Back', ['admin-scholar'], ['class' => 'btn btn-default']) ?>
    </p>

    <?= DetailView::widget([
        'model' => $frameworkModel,
        'attributes' => [
            // 'id',
            'name',
            'webpage',
            'description:html',
        ],
    ]) ?>

</div>

<div class="assessment-protocols-index">

    <h2><?= Html::encode('Assessment Protocols') ?></h2>

    <p>
        <?= Html::a('New Protocol', ['create-protocol', 'id' => $frameworkModel->id], ['class' => 'btn btn-success']) ?>
    </p>

    <?= GridView::widget([
        'dataProvider' => $protocolDataProvider,
        // 'filterModel' => $searchProtocolModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            // 'id',
            // 'assessment_framework_id',
            'name',
            'scope:html',
            [
                'label' => 'Indicators',
                'value' => function ($model) {
                    return count($model->protocolIndicators);
                }
            ],
            [
                'class' => ActionColumn::className(),
                'header' => 'Actions',
                'urlCreator' => function ($action, AssessmentProtocols $model, $key, $index, $column) {
                    $action .= '-protocol';

                    return Url::toRoute([$action, 'id' => $model->id, 'assessment_framework_id' => $model->assessment_framework_id]);
                }
            ],
        ],
    ]); ?>
</div>
