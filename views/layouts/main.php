<?php

/* @var $this \yii\web\View */
/* @var $content string */

use app\assets\AppAsset;
use app\components\CookieBox;
use app\components\EvaluationModeOverlay;
use app\components\GoogleAnalytics;
use app\components\Matomo;
use yii\bootstrap\Nav;
use yii\bootstrap\NavBar;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\Breadcrumbs;

AppAsset::register($this);

?>

<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <script async src="https://www.googletagmanager.com/gtag/js?id=UA-84275353-2"></script>

    <!--Register google analytics-->
    <?= GoogleAnalytics::checkAndAdd() ?>

    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?></title>
    <link rel="shortcut icon" href="<?= Url::to('@web/img/favicon-minimal.ico') ?>" type="image/x-icon" />

    <!-- Register matomo analytics -->
    <?= Matomo::checkAndAdd() ?>
    <?= Matomo::checkAndAddNonScript() ?>

    <?php $this->registerJs("var appBaseUrl = '" . Url::base() . "';", \yii\web\View::POS_HEAD); ?>

    <!-- Open Graph meta tags for better social media link previews -->
    <meta property="og:title" content="<?= Html::encode($this->title) ?>">
    <meta property="og:image" content="<?= Url::to('@web/img/bip-minimal.png', true) ?>">
    <meta property="og:url" content="<?= Url::to('', true) ?>">
    <meta property="og:type" content="website">

    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>

<?= EvaluationModeOverlay::widget([
    'active' => $this->params['evaluationModeActive'] ?? false,
    'label' => 'Evaluation Mode',
    'color' => $this->params['evaluationModeColor'] ?? null,
]) ?>

<div id="overwrap">
    <div class="wrap">
        <?php
        NavBar::begin([
            'brandImage' => '@web/img/bip_white.png',
            'brandUrl' => ['/site/home'],
            'options' => [
                'class' => 'navbar-inverse navbar-fixed-top',
            ],
        ]);

        $serviceIcons = [
            'Finder' => 'fa-solid fa-magnifying-glass',
            'Scholar' => 'fa-solid fa-graduation-cap',
            'Library' => 'fa-solid fa-book',
            'Readings' => 'fa-solid fa-book',
            'Spaces' => 'fa-solid fa-layer-group',
        ];
        $serviceItems = array_map(static function (array $service) use ($serviceIcons): array {
            $label = $service['label'] ?? '';
            $icon = $service['icon'] ?? ($serviceIcons[$label] ?? null);
            $service['label'] = ($icon !== null)
                ? '<i class="' . Html::encode($icon) . '"></i> ' . Html::encode($label)
                : Html::encode($label);
            return $service;
        }, Yii::$app->params['services'] ?? []);

        echo Nav::widget([
            'options' => ['class' => 'navbar-nav navbar-left bip-top-navbar'],
            'items' => [
                [
                    'label' => Yii::$app->session->get('selectedServiceName', 'Services'),
                    'items' => $serviceItems,
                ]
            ],
            'encodeLabels' => false,
            'activateItems' => true,
        ]);

        $items = [
            ['label' => 'About', 'url' => ['/site/about']],
            [
                'label' => 'Blog',
                'url' => ['/site/blog'],
                'active' => Yii::$app->controller->module && Yii::$app->controller->module->id === 'blog',
            ],
            ['label' => 'Data & code', 'url' => ['/site/data']],
            ['label' => 'Indicators', 'url' => ['/site/indicators']],
            ['label' => 'Help', 'url' => ['/site/help']],
            [
                'label' => 'Admin',
                'url' => Yii::$app->user->isGuest || Yii::$app->user->identity->hasAdminPanelAccess()
                    ? ['/admin/overview']
                    : ['/admin/profiles'],
                'active' => Yii::$app->controller->id === 'admin',
                'visible' => ! Yii::$app->user->isGuest && Yii::$app->user->identity->canAccessAdminArea(),
            ]
        ];

        if (Yii::$app->user->isGuest) {
            array_push(
                $items,
                [
                    'label' => 'Log In', 
                    'url' => ['/site/login'],
                    'linkOptions' => [
                        'class' => 'login-nav-link',
                        'data-balloon' => 'Log in or register to unlock advanced features, including creating a researcher profile, personalising your UI experience, using AI-powered tools, and creating reading lists.'
                    ]
                ]
            );
        } else {
            $item = [
                'label' => '<i class="fa-solid fa-user"></i> ' . Yii::$app->user->identity->username,
                'items' => [
                    ['label' => '<i class="fa-solid fa-gears"></i> ' . 'Settings', 'url' => ['/site/settings']],
                    ['label' => '<i class="fa-solid fa-paper-plane"></i> ' . 'Contact & Feedback', 'url' => ['/site/feedback']],
                    ['label' => '<i class="fa-solid fa-right-from-bracket"></i> ' . 'Logout', 'url' => ['/site/logout'], 'linkOptions' => ['data-method' => 'post']]
                ]
            ];
            array_push($items, $item);
        }

        echo Nav::widget([
            'options' => ['class' => 'navbar-nav navbar-right bip-top-navbar'],
            'items' => $items,
            'encodeLabels' => false,
        ]);
        NavBar::end();
        ?>

        <div class="container">
            <!-- <div class="panel panel-danger text-center">
                <div class="panel-heading">
                    <p> BIP FINDER IS CURRENTLY UNDER MAINTENACE!
                    <br/>
                </div>
            </div> -->

            <?= Breadcrumbs::widget([
                'links' => $this->params['breadcrumbs'] ?? [],
            ]) ?>
            <?= $content ?>
        </div>
    </div>

    <?=CookieBox::show()?>
</div>

<?php
// Global modals
require_once(Yii::$app->basePath . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . 'delete_bookmark_modal.php');
// require_once(Yii::$app->basePath . DIRECTORY_SEPARATOR . "views" . DIRECTORY_SEPARATOR . "layouts" . DIRECTORY_SEPARATOR . "mobile_warning_modal.php");
?>

<footer class="footer-new">

    <div class="container">
        <div class="footer-flex">
            <div>
                <a href="http://www.imis.athena-innovation.gr/" target="_blank">
                    <?= Html::img('@web/img/athena_rc.png', ['class' => 'logo-footer img-responsive', 'style' => 'max-height: 30px', 'alt' => 'Athena RC logo']) ?>
                </a>
            </div>
            <div>
                <a href="https://graph.openaire.eu/" target="_blank">
                    <?= Html::img('@web/img/openaire_badge.png', ['class' => 'logo-footer img-responsive', 'style' => 'max-height: 17px', 'alt' => 'Openaire logo']) ?>
                </a>
            </div>
            <div class="text-center">
                Copyright © <?= date('Y') ?>
                <?= Html::a('bip@athenarc', 'mailto: bip@athenarc.gr', ['class' => 'main-green']) ?>
                |
                <?= Html::a('Privacy Settings', Url::toRoute('/site/privacy-settings'), ['class' => 'main-green']) ?>
            </div>
        </div>
    </div>
</footer>


<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
