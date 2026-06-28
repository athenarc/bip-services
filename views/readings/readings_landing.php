<?php

use app\models\ReadingsSearchForm;

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;


$this->title = 'BIP! Services - Readings';
$this->registerCssFile('@web/css/readings-landing.css');

$readings_search_model = new ReadingsSearchForm();

?>

<div id="readings-landing">
    <div class="row">
        <div class="col-xs-12 text-center">
            <h1>BIP! Readings</h1>
        </div>
    </div>

    <div class="readings-landing-banner">
        <?= Html::img('@web/img/readings/bip-readings.jpg', [
            'alt' => 'BIP! Readings',
            'class' => 'img-responsive readings-landing-banner__img',
            'width' => 1536,
            'height' => 1024,
        ]) ?>
        <div class="readings-landing-banner__actions" role="toolbar" aria-label="Readings quick actions">
            <div class="row readings-landing-banner__actions-row">
                <div class="col-xs-12 col-md-offset-3 col-md-6 readings-landing-banner__search-col">
                    <?php
                    $form = ActiveForm::begin([
                        'id' => 'search-form',
                        'method' => 'GET',
                        'action' => Url::to(['readings/search']),
                        'options' => ['class' => 'readings-landing-banner__search-form', 'role' => 'search'],
                        'enableClientValidation' => false,
                        'enableAjaxValidation' => false,
                    ]);
                    ?>
                    <div class="has-search">
                        <?= $form->field($readings_search_model, 'keywords', [
                            'template' => "{input}<span class='glyphicon glyphicon-search form-control-feedback'></span>",
                            'enableClientValidation' => false,
                        ])
                            ->input('search', [
                                'aria-label' => 'Search',
                                'placeholder' => 'Search existing reading lists',
                                'class' => 'search-box form-control',
                            ]) ?>
                        <input type="submit" class="sr-only" hidefocus="true" tabindex="-1">
                    </div>
                    <?php ActiveForm::end(); ?>
                </div>
                <div class="col-xs-12 col-md-3 text-right readings-landing-banner__profile-col">
                    <a href="<?= Url::to(['readings/list']) ?>" class="btn btn-default readings-landing-banner__btn readings-landing-banner__profile-btn">
                        <?php
                        if (! isset($user_id)) {
                            echo 'Sign in to manage your readings';
                        } else {
                            echo 'My readings';
                        }
                        ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="readings-landing-content">
        <h2 class="readings-landing-title help-text">Your research readings, organized.</h2>
        <div class="card">
            <div class="card-body">
                <p class="card-text help-text">
                    BIP! Readings lets researchers create curated reading lists around topics of interest, organize
                    relevant articles, and add personal notes to capture insights. Lists can be easily shared with
                    others, supporting collaboration and knowledge exchange. Currently available in alpha.
                </p>
            </div>
        </div>
    </div>
</div>
