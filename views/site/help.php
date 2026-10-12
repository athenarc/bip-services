<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->registerJsFile('@web/js/scrollToAnchor.js', ['depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/fixed-sidebar.js', ['depends' => [\yii\web\JqueryAsset::class]]);
$this->registerCssFile('@web/css/fixed-sidebar.css');

$this->registerCss('
	.site-about h4 {
		color: #000000;
	}

	#help .toc-heading a,
	#help .toc-heading a:visited,
	#help .toc-heading a:hover,
	#help .toc-heading a:focus,
	#help .toc-heading a:active {
		color: var(--main-color);
		text-decoration: none;
	}
');

$this->title = 'BIP! Services - Help';
?>

<div id="help" class="container site-about">
	<div class="row">
		<div class="col-md-3 sidebar">
			<div id="toc-panel">
				<div class="toc-header">
					<span class="toc-header-title"><i class="fa-solid fa-list-ul"></i> Table of contents</span>
					<span class="toc-header-toggle"><i class="fa-solid fa-chevron-down"></i></span>
				</div>
				<div class="sidebar-body">
					<h5 class="toc-heading"><a href="#bip-account" class="green-bip">BIP! Services account</a></h5>
					<ul>
						<li class="toc-item"><a href="#bip-account-in-a-nutshell" class="toc-link">In a nutshell</a></li>
						<li class="toc-item"><a href="#create-bip-services-account" class="toc-link">Create a BIP! Services account</a></li>
						<li class="toc-item"><a href="#customise-bip-services-account" class="toc-link">Customise your BIP! Services account</a></li>
						<li class="toc-item"><a href="#delete-bip-services-account" class="toc-link">Delete your BIP! Services account</a></li>
						<li class="toc-item"><a href="#reset-password" class="toc-link">Reset your password</a></li>

					</ul>
					<h5 class="toc-heading"><a href="#bip-scholar" class="green-bip">BIP! Scholar</a></h5>
					<ul>
					<li class="toc-item"><a href="#bip-scholar-in-a-nutshell" class="toc-link">In a nutshell</a></li>	
					<li class="toc-item"><a href="#create-bip-scholar-academic-profile" class="toc-link">Create a profile</a></li>
					<li class="toc-item"><a href="#missing-works" class="toc-link">Missing works</a></li>
					</ul>
					<h5 class="toc-heading"><a href="#bip-finder" class="green-bip">BIP! Finder</a></h5>
					<ul>
						<li class="toc-item"><a href="#bip-finder-in-a-nutshell" class="toc-link">In a nutshell</a></li>
						<li class="toc-item"><a href="#bip-finder-search" class="toc-link">Search</a></li>
						<li class="toc-item"><a href="#bip-finder-ai-summaries" class="toc-link">AI-generated summaries</a></li>
					</ul>
					<h5 class="toc-heading"><a href="#bip-spaces" class="green-bip">BIP! Spaces</a></h5>
					<ul>
						<li class="toc-item"><a href="#bip-spaces-in-a-nutshell" class="toc-link">In a nutshell</a></li>
						<li class="toc-item"><a href="#bip-spaces-search" class="toc-link">Search</a></li>
						<li class="toc-item"><a href="#bip-spaces-ai-summaries" class="toc-link">AI-generated summaries</a></li>
						<li class="toc-item"><a href="#bip-spaces-feedback" class="toc-link">Service feedback</a></li>
						<li class="toc-item"><a href="#bip-spaces-config" class="toc-link">Service configuration</a></li>
					</ul>
				</div>
			</div>
		</div>

		<div class="col-md-9 main-content">

	<a href="#bip-account" class="no-underline"><h3 id="bip-account">BIP! Services account</h3></a>

	<a href="#bip-account-in-a-nutshell" class="no-underline"><h4 id="bip-account-in-a-nutshell">In a nutshell</h4></a>
	
	<p class='help-text'>
		A BIP! Services account is free of charge and provides access to advanced functionalities (e.g., AI features), as well as options for 
		<a href="#customise-bip-services-account" class="main-green">customising</a> the services according to your individual needs.

		A single account gives you access to all BIP! Services. Once you sign in to one service, you are automatically signed in to the other BIP! Services 
		as well.
	</p>

	<a href="#create-bip-services-account" class="no-underline"><h4 id="create-bip-services-account">Create a BIP! Services account</h4></a>
	
	<p class='help-text'>
	There are two options for creating a BIP! Scholar account: using local credentials or linking your <a href="https://orcid.org/" class="main-green" target="_blank">ORCID</a> 
	account. If you choose the first option, you will need to create and remember a password for your BIP! Scholar account. If you choose the second option, you can sign in to 
	BIP! Scholar using your ORCID account credentials, without the need to create a separate password.
	</p> 
	
	<p class="help-text">
		<em>A) Local credentials approach.</em> Click the "<?= Html::a('Log In', Url::to(['site/login']), ['class' => 'main-green']) ?>" button in the top-right of the BIP! Services website. 
		Then, click the "<?= Html::a('Sign up', Url::to(['site/login', 'signup' => 1]), ['class' => 'main-green']) ?>" option that exists in the Login page.
	</p>

	<?= Html::img('@web/img/help/help-2.png', ['alt' => 'Sign up', 'class' => 'img-responsive screenshot center-block', 'width' => 630, 'height' => 345]) ?>

	<p class='help-text'>
		Fill out the required fields in the form, select whether you would like to create a <a href="https://bip.imsi.athenarc.gr/scholar" class="main-green" 
		target="_blank">BIP! Scholar</a> profile, and click the "Sign Up" button. After you confirm your email address, you will have your own BIP! Services 
		account. 
	</p>

	<p class='help-text'>
	<em>B)  Linking ORCID approach.</em> Click the "<?= Html::a('Log In', Url::to(['site/login']), ['class' => 'main-green']) ?>" button in the top-right of the BIP! Services website. 
	Then, click the "Or login with ORCID" option. You will be redirected to ORCID for authentication. 

	<p class='help-text'>
	When you choose to sign in using ORCID, BIP! Scholar does not store or have access to your ORCID password or other authentication credentials. Instead, ORCID acts as an 
	identity provider (authentication intermediary). When you select the ORCID sign-in option, you are redirected to ORCID to authenticate securely using your ORCID credentials. 
	Once authentication is successfully completed, ORCID sends BIP! Scholar a secure confirmation of your identity, along with the information that has been authorised for 
	sharing. BIP! Scholar uses this information to sign you in and associate your ORCID identity with your BIP! Scholar account.
	</p>

	<a href="#customise-bip-services-account" class="no-underline"><h4 id="customise-bip-services-account">Customise a BIP! Services account</h4></a>

	<p class='help-text'>
	You can customise various parameters related to the functionality and behaviour of the BIP! Services to create a personalised experience that better suits 
	your needs.

	To access the customisation options, first sign in to your account. Then, click on your username in the top-right corner of the user interface and select 
	"Settings". This will open a range of customisation options that allow you to adjust the BIP! Services according to your preferences and requirements.
	</p>

	<a href="#delete-bip-services-account" class="no-underline"><h4 id="delete-bip-services-account">Delete your BIP! Services account</h4></a>

	<p class='help-text'>
		If you wish to delete your account and all data associated with it that is stored by the BIP! Services, please submit your request to 
		<a href="mailto:bip@athenarc.gr" class="main-green">bip@athenarc.gr</a>. 
		Our support team will process your request as soon as possible. 
	</p>	


	<a href="#reset-password" class="no-underline"><h4 id="reset-password">Reset your password</h4></a>

	<p class='help-text'>
		Click the "<?= Html::a('Log In', Url::to(['site/login']), ['class' => 'main-green']) ?>" button in the top-right corner of the BIP! Services 
		website.

		On the Login page, click the "<?= Html::a('Forgot Password?', Url::to(['site/requestreset']), ['class' => 'main-green']) ?>" option.

		Enter your email address and follow the instructions provided in the email you receive. These instructions will guide you through the process 
		of setting a new password for your account. 
	</p>

	<a href="#bip-scholar" class="no-underline"><h3 id="bip-scholar">BIP! Scholar</h3></a>

	<a href="#bip-scholar-in-a-nutshell" class="no-underline"><h4 id="bip-scholar-in-a-nutshell">In a nutshell</h4></a>

	<p class='help-text'>
		BIP! Scholar enables researchers to create academic profiles showcasing their research activities and career achievements, enriched with contextual 
		information such as <a href="https://credit.niso.org/" class="main-green" target="_blank">CRediT</a> roles, indicators, and narratives.

		The platform provides a range of profile templates that go beyond traditional publication-based CVs, including track-record, narrative, and hybrid 
		formats, supporting more responsible and inclusive representations of research careers. Many templates can also be dynamically customised by viewers 
		to focus on specific topics, roles, or types of research activity. 

		Finally, research assessment experts, exploring new ways to assess and represent research contributions, can create and share your own profile 
		templates, invite volunteer researchers to use them, and gather real-world feedback to refine and improve their ideas.
	</p>

	<a href="#create-bip-scholar-academic-profile" class="no-underline"><h4 id="create-bip-scholar-academic-profile">Create a profile</h4></a>

	<p class='help-text'>
		Go to the main <?= Html::a('BIP! Scholar', Url::to(['scholar/index']), ['class' => 'main-green']) ?> page, sign in and, then, click the "<?= Html::a('Create Profile', Url::to(['scholar/profile']), ['class' => 'main-green']) ?>" button. 
	</p>

	<?= Html::img('@web/img/help/help-5.png', ['alt' => 'Create Scholar profile', 'class' => 'img-responsive screenshot center-block', 'width' => 630, 'height' => 345]) ?>
	
	<p class='help-text'>
		On the new page, click "Link with your ORCID" and follow the ORCID system's instructions to grant permission for syncing your ORCID account with your BIP! Scholar profile.
	</p>

	<p class='help-text'>
		That's it! Your BIP! Scholar profile is now created and includes all public records from your ORCID profile. By default, all profiles remain private for self-monitoring unless you choose to make them public for sharing with everyone.
	</p>

	<a href="#missing-works" class="no-underline"><h4 id="missing-works">Missing works</h4></a>

	<p class='help-text'>
		BIP! Scholar collects your works from the public items listed in your ORCID profile and matches them to OpenAIRE Graph nodes using their PIDs. If a work is missing from your 
		BIP! Scholar profile, please make sure that: it is listed in your ORCID profile; it is marked as a public item in ORCID; and its ORCID metadata include a DOI. If all of these 
		conditions are met, the work may simply not have been indexed by the OpenAIRE Graph yet.
	</p>


	<a href="#bip-finder" class="no-underline"><h3 id="bip-finder">BIP! Finder</h3></a>

	<a href="#bip-finder-in-a-nutshell" class="no-underline"><h4 id="bip-finder-in-a-nutshell">In a nutshell</h4></a>

	<p class='help-text'>
		BIP! Finder is an advanced academic search engine that allows literature exploration and scientific knowledge discovery. It is built upon the 
		<a href="https://graph.openaire.eu/" class="main-green" target="_blank">OpenAIRE Graph</a>, a comprehensive knowledge base of scientific publications and research outputs.
	</p>

	<a href="#bip-finder-search" class="no-underline"><h4 id="bip-finder-search">Search</h4></a>

	<p class='help-text'>
		The environment offers advanced search functionalities for research products (publications, datasets, software, etc) within the domain of interest:
			<ul class="help-text">
				<li>End-users can use keywords to search for a topic of interest.
					<ul>
						<li>Operators AND, OR, and NOT (written in capital letters): Can be used to combine the keywords according to the desired query semantics. Parentheses can be used to group together keywords combined with these operators.</li>
						<li>Space-separated keywords are considered all together by the system, applying an implicit AND operator.</li>
						<li>Double quotes can be used to search for appearances of the enclosed keywords as an exact phrase match.</li>
					</ul>
				</li>
				<li>They can also refine the search results by applying various filters (e.g., impact indicator classes, type of research products).</li>
				<li>Finally, end-users can change the default ranking scheme for the results. An array of impact indicators (detailed <?= Html::a('here', Url::to(['site/indicators']), ['class' => 'main-green', 'target' => '_blank']) ?>) combined with keyword relevance, are among the options. This can be useful for different use cases. For instance, a student drafting a survey on a topic should prioritise works with high <?= Html::a('influence', Url::to(['site/indicators']) . '#Influence', ['class' => 'main-green', 'target' => '_blank']) ?>, while an experienced researcher who revisits the same topic may prefer to find works with high <?= Html::a('popularity', Url::to(['site/indicators']) . '#Popularity', ['class' => 'main-green', 'target' => '_blank']) ?>).</li>
			</ul>
	</p> 

	<p class='help-text'>
		The search results appear as a list of rows. Each row displays valuable metadata for the respective research product including predetermined annotations from the connected knowledge base. A snapshot of the respective search interface, with the top results displayed, can be found below. 
	</p>

	<?= Html::img('@web/img/help/bip-finder-ui.png', ['alt' => 'BIP! Finder UI', 'class' => 'img-responsive screenshot center-block', 'width' => 630, 'height' => 345]) ?>

	
	<a href="#bip-finder-ai-summaries" class="no-underline"><h4 id="bip-finder-ai-summaries">AI-generated summaries (for registered users).</h4></a>

	<p class='help-text'>
		Registered BIP! Finder end-users have also the option to ask for AI-generated summaries of the top search results. This can be done by clicking on the “Summarise top results” button placed at the top right corner of the search results section. The summaries are generated by a generative AI model that synthesizes the titles and abstracts from the top-k search results. By default, k is set to 5, but users can adjust this value to regenerate the summary based on a different number of results. Please note that a daily quota limits the number of summaries each user can produce, and a counter displays the remaining allowance.    
	</p>

	<p class='help-text'>
		This feature offers an interesting use case: comparing summaries generated using different ranking schemes. For example, a substantial difference in the narrative between summaries based on <?= Html::a('popularity', Url::to(['site/indicators']) . '#Popularity', ['class' => 'main-green', 'target' => '_blank']) ?> versus <?= Html::a('influence', Url::to(['site/indicators']) . '#Influence', ['class' => 'main-green', 'target' => '_blank']) ?>, ranking could indicate a shift in the prevailing literature's focus over time.
	</p>

	<a href="#bip-spaces" class="no-underline"><h3 id="bip-spaces">BIP! Spaces</h3></a>

	<a href="#bip-spaces-in-a-nutshell" class="no-underline"><h4 id="bip-spaces-in-a-nutshell">In a nutshell</h4></a>

	<p class='help-text'>
		Each BIP! Space is an academic search engine tailored for the needs of a specific organisation or community. More importantly, each space is connected with a knowledge base that encodes annotations related to the domain of interest determined by the organisation or community that owns it. A BIP! Space is created upon request (if you are interested, please send an email at <?= Html::mailto('bip@athenarc.gr', 'bip@athenarc.gr', ['class' => 'main-green']) ?>). 
	</p>

	<a href="#bip-spaces-search" class="no-underline"><h4 id="bip-spaces-search">Search</h4></a>

	<p class='help-text'>
	The environment offers advanced search functionalities for research products (publications, datasets, software, etc) within the domain of interest:
		<ul class="help-text">
			<li>End-users can use keywords to search for a topic of interest.</li>
			<ul>
				<li>Operators AND, OR, and NOT (written in capital letters) can be used to combine the keywords according to the desired query semantics. Parentheses can be used to group together keywords combined with these operators.</li>
				<li>Space-separated keywords are considered all together by the system, applying an implicit AND operator.</li>
				<li>Double quotes can be used to search for appearances of the enclosed keywords as an exact phrase match.</li>
			</ul>
			<li>They can also refine the search results by applying various filters (e.g., impact indicator classes, type of research products).</li>
			<li>Finally, end-users can change the default ranking scheme for the results. An array of impact indicators (detailed <?= Html::a('here', Url::to(['site/indicators']), ['class' => 'main-green', 'target' => '_blank']) ?>) combined with keyword relevance, are among the options. This can be useful for different use cases. For instance, a student drafting a survey on a topic should prioritise works with high <?= Html::a('influence', Url::to(['site/indicators']) . '#Influence', ['class' => 'main-green', 'target' => '_blank']) ?>, while an experienced researcher who revisits the same topic may prefer to find works with high <?= Html::a('popularity', Url::to(['site/indicators']) . '#Popularity', ['class' => 'main-green', 'target' => '_blank']) ?>).</li>
		</ul>
	</p>

	<p class='help-text'>
		The search results appear as a list of rows. Each row displays valuable metadata for the respective research product including predetermined annotations from the connected knowledge base. A snapshot of the respective search interface, with the top results displayed, can be found below. 
	</p>

	<?= Html::img('@web/img/help/bip-spaces-ui.png', ['alt' => 'BIP! Spaces UI', 'class' => 'img-responsive screenshot center-block', 'width' => 630, 'height' => 345]) ?>


	<a href="#bip-spaces-ai-summaries" class="no-underline"><h4 id="bip-spaces-ai-summaries">AI-generated summaries (for registered users)</h4></a>

	<p class='help-text'>
		Registered BIP! Space end-users have also the option to ask for AI-generated summaries of the top search results. This can be done by clicking on the “Summarise top results” button placed at the top right corner of the search results section. The summaries are generated by a generative AI model that synthesizes the titles and abstracts from the top-k search results. By default, k is set to 5, but users can adjust this value to regenerate the summary based on a different number of results. Please note that a daily quota limits the number of summaries each user can produce, and a counter displays the remaining allowance.    
	</p>
	<p class='help-text'>
		This feature offers an interesting use case: comparing summaries generated using different ranking schemes. For example, a substantial difference in the narrative between summaries based on <?= Html::a('popularity', Url::to(['site/indicators']) . '#Popularity', ['class' => 'main-green', 'target' => '_blank']) ?>  versus <?= Html::a('influence', Url::to(['site/indicators']) . '#Influence', ['class' => 'main-green', 'target' => '_blank']) ?> ranking could indicate a shift in the prevailing literature's focus over time.
	</p>

	<a href="#bip-spaces-feedback" class="no-underline"><h4 id="bip-spaces-feedback">Service feedback (for registered users, if enabled by the owner)</h4></a>

	<p class='help-text'>
	BIP! Space owners can enable the “Feedback Mode” to gather end-user input. This mode adds two distinct feedback mechanisms to the space:

	<ul class="help-text">
		<li>Result Evaluation: Users can assess the relevance or appropriateness of search results by clicking the “✓” (tick) or “x” (cross) icon next to an entry.</li>
		<li>Annotation Verification: Users confirm the correctness of an annotation by clicking “✓” or report an error by clicking “x”.</li>
	</ul>

	<p class='help-text'>
		All feedback (“✓” or “x”) is immediately stored in the internal database upon clicking. Crucially, this feedback does not immediately alter the underlying database or knowledge base. Changes based on the collected feedback can be implemented later, upon request from the Space owner. If a feedback button was clicked accidentally, the user can click the same button again to cancel the submission.
	</p>

	<a href="#bip-spaces-config" class="no-underline"><h4 id="bip-spaces-config">Service configuration (for space owners)</h4></a>
	<p class='help-text'>
		Each space can be tailored according to the needs of the organisation or community that owns it. There are various customisation options related to:
		<ul class="help-text">
			<li>The styling of the space (e.g., logo, color schemes).</li>
			<li>The default search configuration (e.g., default ranking scheme and filters).</li>
		</ul>
	</p>
	<p class='help-text'>
		Apart from that, the space owner can determine the knowledge base to be used for the annotations, as well as the set of annotations to be displayed in the results. Currently, all these configurations are made by the BIP! Services support team after consultation with the space owner. 
	</p>
		</div>
	</div>
</div>
