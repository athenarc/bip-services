<?php

/* @var $this yii\web\View */

use yii\helpers\Url;
use yii\web\View;

$this->title = 'BIP! Data & API';
$this->registerJsFile('@web/js/third-party/swagger/swagger-ui-bundle.js', ['position' => View::POS_HEAD, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/third-party/swagger/swagger-ui-standalone-preset.js', ['position' => View::POS_HEAD, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerCssFile('@web/css/third-party/swagger/swagger-ui.css');
$this->registerCssFile('@web/css/swagger.css');
$this->registerJsFile('@web/js/scrollToAnchor.js', ['depends' => [\yii\web\JqueryAsset::className()]]);

?>
<script src="https://cdn.jsdelivr.net/gh/athenarc/bip-plugin@main/embed.min.js"></script>
    <div class="site-about help-text">

        <div class="data-section">

            <h1>
                <i class="fa fa-database"></i> Data
            </h1>
            <hr/>

            <!-- BIP! Overview -->
            <p>
                BIP! currently contains data for <b>more than <?= $articlesCount ?>M research works</b>. 
                For each work, the database includes metadata such as its DOI, title, author list, publication year, and venue, 
                as well as its citations. 
                All metadata are used to support the operation of the BIP! Services. Citation data are used to construct a 
                comprehensive citation network of the research works stored in the database, on top of which the provided 
                <a href='<?= Url::to(['site/indicators']) ?>' class="main-green">citation-based impact indicators</a> are 
                calculated. The majority of the metadata collected for each work (including the citations) are collected from the 
                <a href="https://graph.openaire.eu/" class="main-green" target="_blank">
                OpenAIRE Graph <i class="fa fa-external-link-square" aria-hidden="true"></i></a>; currently, the 
                <a href="https://docs.openalex.org/api-entities/topics" class="main-green" target="_blank">OpenAlex Topics
                <i class="fa fa-external-link-square" aria-hidden="true"></i></a>, i.e., the fourth and most specific level of the 
                OpenAlex topic hierarchy (domain, field, subfield, topic), are used for the topic classification of research works. 
            </p>



            <!-- Dataset Dumps -->
            <div class="dataset-dumps">

                <a href="#downloads" class="no-underline" style="color: inherit;">
                    <h3 id="downloads"> Downloads </h3>
                </a>

                <p>
                    <i class="fa fa-database"></i> <b>BIP! DB Dataset.</b> The latest dataset files including all citation-based impact indicators are openly available at 
                    <a href="https://doi.org/10.5281/zenodo.4386934" class="main-green" target="_blank">
                        10.5281/zenodo.4386934 <i class="fa fa-external-link-square" aria-hidden="true"></i>
                    </a>
                    <div class="grey-text">
                        &mdash; Intermediate releases (versions 3 to 4) can be found on
                        <a href="https://figshare.com/articles/dataset/BIP_DB_A_Dataset_of_Impact_Measures_for_Scientific_Publications/16733170/1" class="main-green" target="_blank">
                            figshare <i class="fa fa-external-link-square" aria-hidden="true"></i>
                        </a>
                    </div>
                </p>
                
                <p>
                    Note that, all impact indicators, starting from version 5.0.0, are also available via the 
                    <a href="https://zenodo.org/doi/10.5281/zenodo.3516917" class="main-green" target="_blank">
                        OpenAIRE Graph Dataset <i class="fa fa-external-link-square" aria-hidden="true"></i>
                    </a>
                </p>

                <p>
                    <i class="fa fa-database"></i> <b>BIP! NDR Dataset.</b> The BIP! NDR (No DOI Refs) dataset includes millions of citations exracted from thousands of Computer Science conference or 
                    workshop papers that, according to DBLP, lack DOIs. 
                    It is available at
                    <a href="https://doi.org/10.5281/zenodo.7962019" class="main-green" target="_blank">
                    10.5281/zenodo.7962019 <i class="fa fa-external-link-square" aria-hidden="true"></i>
                    </a>
                </p>
            </div> 
        </div>

        <p>
            <a href="#api" class="no-underline" style="color: inherit;">
                <h3 id="api"> API </h3>
            </a>
            All impact indicators calculated by BIP! can be retrieved via the interface below or via our <a href="https://bip-api.imsi.athenarc.gr/documentation" class="main-green" target="_blank">public API <i class='fa fa-external-link-square' aria-hidden='true'></i></a>.
        </p>

        <p>
            <h3>Terms of use</h3>
            The datasets and API are provided on an "as-is" basis, without any guarantees or warranties of any kind; they are made available under the terms of the <a href="https://creativecommons.org/public-domain/cc0/" target="blank" class="main-green">Creative Commons Zero License (CC0)</a>.
        </p>

        <br/>
        <h1 id="code">
            <i class="fa fa-code"></i> Code
        </h1>
        <hr/>

        <p>
            <a href="#repos" class="no-underline" style="color: inherit;">
                <h3 id="repos">
                    Main code repositories
                </h3>
            </a>

            All front-ends, libraries, scripts, and tools of BIP! Services are offered as open-source code developed and maintained by the BIP! team. The most important 
            code repositories are the following:
            <ul>
                <li>
                    <strong>BIP! Services</strong> – the web UI of the BIP! Services itself 
                    (<a href="https://github.com/athenarc/bip-services" class="main-green" target="_blank">repository</a>)
                <li>
                    <strong>BIP! Ranker</strong> – a framework for ranking reasearch works based on multiple citation-based impact indicators 
                    (<a href="https://github.com/athenarc/Bip-Ranker" class="main-green" target="_blank">repository</a>, 
                    <a href="https://doi.org/10.5281/zenodo.10564109" class="main-green" target="_blank">10.5281/zenodo.10564109</a>)
                </li>
                <li>
                    <strong>BIP! Scholar Indicators</strong> – a library to aggreagate bibliometric indicators for researchers:
                    (<a href="https://github.com/athenarc/bip-scholar-indicators" class="main-green" target="_blank">repository</a>)
                </li>
                <li>
                    <strong>BIP! NDR Workflow</strong> – a workflow for updating the BIP! NDR (NoDoiRefs) dataset
                    (<a href="https://github.com/athenarc/bip-ndr-workflow" class="main-green" target="_blank">repository</a>)
                </li>
            </ul>

            <a href="#badges" class="no-underline" style="color: inherit;">
                <h3 id="badges">
                    BIP! Badges
                </h3>
            </a>
            A lightweight JavaScript library that provides an elegant way to display interactive badges that visualize citation-based impact indicators of research works and researchers.
            Please follow <a href="https://github.com/athenarc/bip-plugin?tab=readme-ov-file#quick-start" class="main-green" target="_blank">these instructions</a> to embed badges, like the ones shown below, into your web page.
            <br><br>


            <div class="panel panel-default">
                <div class="panel-heading main-green">
                    <i class="fa fa-exclamation-circle"></i> Examples of BIP! Badges
                </div>
                <div class="panel-body">
                    <strong>Paper-level badge</strong>:
                    <br>
                    <div class="bip-embed" data-doi="10.1093/nar/gkx1141"></div>

                    <br>
                    <strong>Researcher stats badge</strong>:
                    <br>
                    <div class="bip-scholar-embed" data-orcid="0000-0003-0555-4128"></div>

                    <br>
                    <strong>Compact researcher stats badge</strong>:
                    <br>
                    <div class="bip-scholar-embed" data-orcid="0000-0003-0555-4128" data-layout="compact"></div>
                </div>
            </div>
        </p>

    </div>
