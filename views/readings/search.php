<?php

use app\components\ReadingListResultItem;
use Yii;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\LinkPager;

/* @var $this yii\web\View */
$this->title = 'BIP! Services - Search reading lists';

?>

<div class="site-index">
    <div class="jumbotron">
        <h1>
            <a href="<?= Url::to(['blog/default/view', 'id' => 1]) ?>">
                <?= Html::img('@web/img/bip-minimal-10-years.png', ['class' => 'img-responsive center-block', 'width' => 200, 'title' => 'Celebrating 10 Years of BIP! Services']) ?>
            </a>
        </h1>
        <p style = "margin-top:-10px;">
            Explore existing reading lists
        </p>
        

        <?php
            $form = ActiveForm::begin(['id' => 'search-form', 'method' => 'GET', 'action' => Url::to(['/library/search']), 'options' => []]);
        ?>

        <div class='row'>
            <div class="col-md-8 col-md-offset-2">
                <div class='has-search'>
                    <?= $form->field($search_model, 'keywords', ['template' => "{input}<span class='glyphicon glyphicon-search form-control-feedback'></span>{error}"])
                        ->input('search', [
                            'autofocus' => true,
                            'aria-label' => 'Search',
                            'placeholder' => 'Search reading lists using title or description',
                            'class' => 'search-box form-control']) ?>
                    
                    <!-- class sr-only instead of hidden because of Safari browser -->
                    <input type="submit" class="sr-only" hidefocus="true" tabindex="-1">
                </div>
            </div>
        </div>
        <div class='row'>
            <div id="loading_results">
                <i class="fa fa-spinner fa-pulse fa-3x fa-fw"></i> <br/><br/>
                Loading results (it may take a couple of seconds)...
            </div>
        </div>
        <div class='row grey-text'>
            <div class='col-xs-12'>
                <div class = "inline-block-d" style = "margin:0 8px">
                    <?= $form->field($search_model, 'ordering')->dropdownList(
                                [
                            'title' => 'Title (alphabetically)',
                        ],
                                [
                            'onchange' => '$(this).closest(\'form\').submit()',
                            'style' => ['display' => 'inline-block', 'width' => 'auto', 'color' => 'grey']
                        ]
                            );?>
                </div>
            </div>
        </div>
        <?php ActiveForm::end(); ?>

        <?php if (! empty($results['rows'])) { ?>
            <div class='container-fluid'>
                <div id="results_hdr" class='row'>
                    <div class='col-md-3 text-center results-header'><?= Yii::$app->formatter->asDecimal($results['pagination']->totalCount, 0) ?> results (<?=  Yii::$app->formatter->asDecimal($results['pagination']->pageCount, 0) ?> pages)</div>
                    <div class='col-md-6 text-center'><?= LinkPager::widget(['pagination' => $results['pagination'],
                        'maxButtonCount' => 5,
                        'firstPageLabel' => '<i class="fa-solid fa-backward-fast"></i>',
                        'lastPageLabel' => '<i class="fa-solid fa-forward-fast"></i>']);
                    ?>
                    </div>
                </div>
                <div id='results_tbl' class='row'>
                    <div class='col-md-12'>
                        <?php foreach ($results['rows'] as $result) {
                        echo ReadingListResultItem::widget([
                                'id' => $result->id,
                                'title' => $result->title,
                                'description' => $result->description,
                                'slug' => $result->slug,
                                'user' => $result->user
                            ]);
                    } ?>
                    </div>
                </div>
                <div id="results_ftr" class='row'>
                    <div class='col-md-12 text-center'><?= LinkPager::widget(['pagination' => $results['pagination'],
                        'maxButtonCount' => 5,
                        'firstPageLabel' => '<i class="fa-solid fa-backward-fast"></i>',
                        'lastPageLabel' => '<i class="fa-solid fa-forward-fast"></i>']);
                    ?></div>
                </div>
            </div>
        <?php } else { ?>
            <div id='results_set'>
                <?php if ($search_model->keywords != '') { ?>
                    <p class="help-text" style="text-align: center;">No results found!<br/>
                    Please check your spelling or try again with different input parameters</p>
                <?php } else { ?>
                    <br/><br/><br/>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>

