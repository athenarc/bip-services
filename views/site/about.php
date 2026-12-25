<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

$this->title = 'BIP! Services - About';
$this->registerCssFile('@web/css/about.css');
$this->registerJsFile('@web/js/toggleCollapseArrow.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/scrollToAnchor.js', ['depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('https://cdn.jsdelivr.net/gh/athenarc/bip-plugin@main/embed.min.js', ['position' => View::POS_END]);

?>

<div class="container">
    <h1>
        About
    </h1>
    <hr/>

	<a href="#bip-services" class="no-underline"><h3 id="bip-services">BIP! Services</h3></a>
    <div class="help-text">
        <p>
            <b>The suite</b>. BIP! Services, is a suite of services designed to support researchers and other stakeholders with scientific knowledge discovery, research assessment, and other use cases related to their everyday routines. The suite comprises four services, <a href='<?= Url::to(['/search']) ?>' class="main-green" target="_blank">Finder</a>, <a href='<?= Url::to(['/scholar']) ?>' class="main-green" target="_blank">Scholar</a>, <a href='<?= Url::to(['/library']) ?>' class="main-green" target="_blank">Library</a>, and <a href='<?= Url::to(['/spaces']) ?>' class="main-green" target="_blank">Spaces</a>, each addressing different researcher needs, supporting activities that are common across diverse scientific domains. For more information regarding BIP! Services visit <a href='<?= Url::to(['/site/home']) ?>' class="main-green" target="_blank">here</a>.
        </p>
        <p>
            <b>History</b>. The first service offered was BIP! (<u>BI</u>bliogra<u>P</u>hy) Finder in 2016, which also inspired the name of the suite, followed by Library (formerly Readings), Scholar, and Spaces. BIP! Finder was originally built on top of <a href='https://www.nlm.nih.gov/medline/medline_home.html' class="main-green" target="_blank"> MEDLINE</a>, focusing on the exploration of publications in the Life Sciences domain. This focus was reflected in the original meaning of the BIP! acronym: Biomedical Publications Finder. However, starting in 2018, the service began incorporating multidisciplinary data, prompting a rebranding to better represent this broader scope. The <a href='https://dl.acm.org/doi/10.1145/3357384.3357850' class="main-green" target="_blank">first peer-reviewed article presenting BIP! Finder</a> was published in the Proceedings of the 28th ACM International Conference on Information and Knowledge Management (CIKM 2019) and was presented between November 3rd-7th in Beijing, where the conference was held.
        </p>
    </div>

    <h3 id="visual-identity">Visual identity</h3>
    <div class="help-text">
        <p>
            See how the BIP! logo has evolved, its special editions and our colours on the
            <?= Html::a('Visual identity', ['site/identity'], ['class' => 'main-green']) ?> page.
        </p>
    </div>

    <h3>Our team</h3>

    <div class="help-text-left team-members-section">
        <div class="row team-members-grid">
            <?php foreach (Yii::$app->params['teamMembers']['current'] as $member): ?>
                <?= $this->render('_team_member_card', ['member' => $member, 'showRole' => true]) ?>
            <?php endforeach; ?>
        </div>
    </div>


    <h3>
        <a href="#former-team" data-toggle="collapse" class="custom-collapse text-decoration-none" 
        aria-expanded="false">
            <span class="green-text">Former team members</span>
            <i id="custom_expand_icon" class="fa fa-chevron-down grey-link" style="font-size:0.8em;"></i>
        </a>
    </h3>

    <div id="former-team" class="collapse help-text-left team-members-section" role="tabpanel">
        <div class="row team-members-grid">
            <?php foreach (Yii::$app->params['teamMembers']['former'] as $member): ?>
                <?= $this->render('_team_member_card', ['member' => $member, 'showRole' => false]) ?>
            <?php endforeach; ?>
        </div>
    </div>
    
	<a href="#how-to-cite" class="no-underline"><h3 id="how-to-cite">How to cite</h3></a>

    <div class="help-text">

        <p>We kindly ask that any published research using <b>BIP! Finder</b>, <b>BIP! Scholar</b>, <b>BIP! DB</b>, or <b>BIP! NDR</b> cites the corresponding papers listed below:</p>

        <div class="citation-section">
            <h4>BIP! Finder</h4>
            <?= $this->render('_about_citation_panel', [
                'doi' => '10.1145/3357384.3357850',
                'content' => 'T. Vergoulis, S. Chatzopoulos, I. Kanellos, P. Deligiannis, C. Tryfonopoulos, T. Dalamagas: <b>BIP! Finder: Facilitating scientific literature search by exploiting impact-based ranking.</b> <i>Proceedings of the 28<sup>th</sup> ACM International Conference on Information and Knowledge Management (CIKM)</i>, 2019 '
                    . '<small>' . Html::a('(BibTeX)', '@web/files/bip-finder.bib', ['class' => 'grey-link']) . '</small>',
            ]) ?>

            <h4>BIP! Scholar</h4>
            <?= $this->render('_about_citation_panel', [
                'doi' => '10.1145/3529372.3533296',
                'content' => 'T. Vergoulis, S. Chatzopoulos, K. Vichos, I. Kanellos, A. Mannocci, N. Manola, P. Manghi: <b>BIP! Scholar: A Service to Facilitate Fair Researcher Assessment.</b> <i>Joint Conference on Digital Libraries (JCDL)</i>, 2022 '
                    . '<small>' . Html::a('(BibTeX)', '@web/files/bip-scholar.bib', ['class' => 'grey-link']) . '</small>',
            ]) ?>

            <h4>BIP! DB</h4>
            <?= $this->render('_about_citation_panel', [
                'doi' => '10.1145/3442442.3451369',
                'content' => 'T. Vergoulis, I. Kanellos, C. Atzori, A. Mannocci, S. Chatzopoulos, S. La Bruzzo, N. Manola, P. Manghi: <b>BIP! DB: A Dataset of Impact Measures for Scientific Publications.</b> <i>International Workshop on Scientific Knowledge: Representation, Discovery, and Assessment (Sci-K) @ The Web Conf</i>, 2021 '
                    . '<small>' . Html::a('(BibTeX)', '@web/files/bip-db.bib', ['class' => 'grey-link']) . '</small>',
            ]) ?>

            <h4>BIP! NDR</h4>
            <?= $this->render('_about_citation_panel', [
                'doi' => '10.1007/978-3-031-43849-3_9',
                'content' => 'P. Koloveas, S. Chatzopoulos, C. Tryfonopoulos, T. Vergoulis: <b>BIP! NDR (NoDoiRefs): A Dataset of Citations From Papers Without DOIs in Computer Science Conferences and Workshops.</b> <i>International Conference on Theory and Practice of Digital Libraries (TPDL)</i>, 2023 '
                    . '<small>' . Html::a('(BibTeX)', '@web/files/bip-ndr.bib', ['class' => 'grey-link']) . '</small>',
            ]) ?>
        </div>

        <p>Thank you for supporting these tools and datasets by acknowledging their respective publications.</p>

    </div>


    <h3>
        <?= Html::a(
                'Other relevant publications <i class="fa fa-external-link-square" aria-hidden="true"></i>',
                Url::to(['/library/list/' . (int) Yii::$app->params['aboutRelevantPublicationsReadingListId']]),
                ['class' => 'main-green', 'target' => '_blank', 'encode' => false]
            ) ?>
    </h3>


    <h3>Contact us</h3>
    <div class="help-text-left">
        <div>Send us your feedback at:</div>
        <div style="margin-left:20px">
            <div><i class="fa fa-fw fa-envelope" aria-hidden="true"></i> <b>Email:</b> <a href="mailto:bip@athenarc.gr" class="main-green">bip@athenarc.gr</a></div>
            <div><i class="fa fa-fw fa-map-marker" aria-hidden="true"></i> <b>Address:</b> Athena Research Center, Egialias 19 & Chalepa, Maroussi 15125, Greece</div>
        </div>
    </div>
</div>
