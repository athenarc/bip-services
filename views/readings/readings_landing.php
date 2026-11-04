<?php

use app\models\ReadingsSearchForm;

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;


$this->title = 'BIP! Services - Library';
$this->registerCssFile('@web/css/readings-landing.css');

$readings_search_model = new ReadingsSearchForm();

?>

<div id="readings-landing">
    <div class="row">
        <div class="col-xs-12 text-center">
            <h1>BIP! Library</h1>
        </div>
    </div>

    <div class="readings-landing-banner__actions" role="toolbar" aria-label="Library quick actions">
        <div class="row readings-landing-banner__actions-row">
            <div class="col-xs-12 col-md-offset-3 col-md-6 readings-landing-banner__search-col">
                <?php
                $form = ActiveForm::begin([
                    'id' => 'search-form',
                    'method' => 'GET',
                    'action' => Url::to(['/library/search']),
                    'options' => ['class' => 'readings-landing-banner__search-form', 'role' => 'search'],
                    'enableClientValidation' => false,
                    'enableAjaxValidation' => false,
                ]);
                ?>
                <div class="bip-search-box">
                    <div class="has-search">
                        <?= $form->field($readings_search_model, 'keywords', [
                            'template' => "{input}<span class='glyphicon glyphicon-search form-control-feedback' aria-hidden='true'></span>",
                            'options' => ['class' => 'form-group has-feedback'],
                            'enableClientValidation' => false,
                        ])
                            ->input('search', [
                                'aria-label' => 'Search',
                                'placeholder' => 'Search existing reading lists',
                                'class' => 'search-box form-control',
                                'autocomplete' => 'off',
                            ]) ?>
                        <input type="submit" class="sr-only" hidefocus="true" tabindex="-1">
                    </div>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
            <div class="col-xs-12 col-md-3 text-right readings-landing-banner__profile-col">
                <a href="<?= Url::to(['/library/list']) ?>" class="btn btn-default readings-landing-banner__btn readings-landing-banner__profile-btn">
                    <?php
                    if (! isset($user_id)) {
                        echo 'Sign in to manage your library';
                    } else {
                        echo 'My Library';
                    }
                    ?>
                </a>
            </div>
        </div>
    </div>
    <div class="readings-landing-banner">
        <?= Html::img('@web/img/readings/bip-readings.jpg', [
            'alt' => 'BIP! Library',
            'class' => 'img-responsive readings-landing-banner__img',
            'width' => 1536,
            'height' => 1024,
        ]) ?>
    </div>

    <div class="readings-landing-content">
        <h2 class="readings-landing-title help-text">Your research library, organized.</h2>
        <div class="card">
            <div class="card-body">
                <p class="card-text help-text">
                    BIP! Library lets researchers to bookmark article of interest and organize them in curated lists. 
                    Researchers can also add personal notes to capture insights. Lists can be easily shared with
                    others, supporting collaboration and knowledge exchange. 
                </p>
            </div>
        </div>
    </div>
</div>
