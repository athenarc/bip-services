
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
					<h5 class="toc-heading"><a href="#bip-finder" class="green-bip">BIP! Finder</a></h5>
					<ul>
						<li class="toc-item"><a href="#bip-finder-in-a-nutshell" class="toc-link">In a nutshell</a></li>
						<li class="toc-item"><a href="#bip-finder-search" class="toc-link">Search</a></li>
						<li class="toc-item"><a href="#bip-finder-search-strategies" class="toc-link">Search strategies</a></li>
						<li class="toc-item"><a href="#bip-finder-comb-ranking" class="toc-link">How the combined ranking works</a></li>
						<li class="toc-item"><a href="#bip-finder-ai-summaries" class="toc-link">AI-generated summaries</a></li>
					</ul>
					<h5 class="toc-heading"><a href="#bip-library" class="green-bip">BIP! Library</a></h5>
					<ul>
						<li class="toc-item"><a href="#bip-library-in-a-nutshell" class="toc-link">In a nutshell</a></li>
						<li class="toc-item"><a href="#bip-library-bookmarks" class="toc-link">Bookmarks &amp; annotations</a></li>
						<li class="toc-item"><a href="#bip-library-lists" class="toc-link">Lists of works</a></li>
						<li class="toc-item"><a href="#bip-library-sharing" class="toc-link">Sharing &amp; discovery</a></li>
					</ul>
					<h5 class="toc-heading"><a href="#bip-scholar" class="green-bip">BIP! Scholar</a></h5>
					<ul>
						<li class="toc-item"><a href="#bip-scholar-in-a-nutshell" class="toc-link">In a nutshell</a></li>	
						<li class="toc-item"><a href="#create-bip-scholar-academic-profile" class="toc-link">Create a profile</a></li>
						<li class="toc-item"><a href="#missing-works" class="toc-link">Missing works</a></li>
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
		A BIP! Services account is free of charge and provides access to advanced functionalities (e.g., personal library management, AI features), as well as options for 
		<a href="#customise-bip-services-account" class="main-green">customising</a> the services according to your individual needs.

		A single account gives you access to all BIP! Services. Once you sign in to one service, you are automatically signed in to the other BIP! Services 
		as well.
	</p>

	<a href="#create-bip-services-account" class="no-underline"><h4 id="create-bip-services-account">Create a BIP! Services account</h4></a>
	
	<p class='help-text'>
		There are two options for creating a BIP! Services account: using local credentials or linking your <a href="https://orcid.org/" class="main-green" target="_blank">ORCID</a> 
		account. If you choose the first option, you will need to create and remember a password for your BIP! Services account. If you choose the second option, you can sign in to 
		BIP! Services using your ORCID account credentials, without the need to create a separate password.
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
		<em>B) Linking ORCID approach.</em> Click the "<?= Html::a('Log In', Url::to(['site/login']), ['class' => 'main-green']) ?>" button in the top-right of the BIP! Services website. 
		Then, click the "Or login with ORCID" option. You will be redirected to ORCID for authentication. 
	</p>

	<p class='help-text'>
		When you choose to sign in using ORCID, BIP! Services does not store or have access to your ORCID password or other authentication credentials. Instead, ORCID acts as an 
		identity provider (authentication intermediary). When you select the ORCID sign-in option, you are redirected to ORCID to authenticate securely using your ORCID credentials. 
		Once authentication is successfully completed, ORCID sends BIP! Services a secure confirmation of your identity, along with the information that has been authorised for 
		sharing. BIP! Services uses this information to sign you in and associate your ORCID identity with your BIP! Services account.
	</p>

	<a href="#customise-bip-services-account" class="no-underline"><h4 id="customise-bip-services-account">Customise your BIP! Services account</h4></a>

	<p class='help-text'>
		You can customise various parameters related to the functionality and behaviour of the BIP! Services to create a personalised experience that better suits 
		your needs.

		To access the customisation options, first sign in to your account. Then, click on your username in the top-right corner of the user interface and select 
		"<?= Html::a('Settings', Url::to(['site/settings']), ['class' => 'main-green']) ?>". From there, you can configure:
	</p>
	<ul class="help-text">
		<li><strong>Finder result ranking:</strong> Choose how keyword relevance is combined with impact indicators when ordering search results (<em>Combined (impact &amp; keywords)</em>, <em>Impact only</em>, or <em>Keywords only</em>).</li>
		<li><strong>Scholar profile settings:</strong> Toggle your profile visibility (public or private) or unlink your ORCID record.</li>
		<li><strong>Privacy preferences:</strong> Manage analytics tracking preferences and review the privacy policy.</li>
		<li><strong>Account &amp; AI features:</strong> Enable or disable the AI assistant, choose your preferred AI model (all available models are hosted locally on BIP! Services servers), change your password, or generate an API authentication token.</li>
	</ul>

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


	<a href="#bip-finder" class="no-underline"><h3 id="bip-finder">BIP! Finder</h3></a>

	<a href="#bip-finder-in-a-nutshell" class="no-underline"><h4 id="bip-finder-in-a-nutshell">In a nutshell</h4></a>

	<p class='help-text'>
		<?= Html::a('BIP! Finder', Url::to(['site/index']), ['class' => 'main-green']) ?> is an advanced academic search engine that allows literature exploration and scientific knowledge discovery across scientific domains. It is built upon the 
		<a href="https://graph.openaire.eu/" class="main-green" target="_blank">OpenAIRE Graph</a>, a comprehensive knowledge base of scientific publications and research outputs.
	</p>

	<a href="#bip-finder-search" class="no-underline"><h4 id="bip-finder-search">Search</h4></a>

	<p class='help-text'>
		The environment offers advanced search functionalities for research products (publications, datasets, software, etc.):
	</p>
	<ul class="help-text">
		<li><strong>Keyword &amp; Boolean queries:</strong> End-users can use keywords and rich query syntax to search for a topic of interest (by default, untagged keywords search across <strong>titles</strong> and <strong>abstracts</strong>):
			<ul>
				<li><strong>Boolean operators:</strong> Operators <code>AND</code>, <code>OR</code>, and <code>NOT</code> (written in capital letters) can be used to combine keywords according to the desired query semantics. To exclude a term or phrase, you can also use the <code>-</code> or <code>!</code> prefix placed <strong>immediately before</strong> the keyword or phrase <strong>without a space</strong> (e.g., <code>-survey</code>, <code>!"case report"</code>). Parentheses <code>(...)</code> can be used to group expressions.</li>
				<li><strong>Implicit AND across fields:</strong> Space-separated keywords are combined with an implicit <code>AND</code> operator and can match across the title and abstract of the same record.</li>
				<li><strong>Exact phrases &amp; proximity search:</strong> Double quotes <code>"..."</code> search for appearances of the enclosed keywords as an exact phrase match. Appending <code>~N</code> to a phrase (e.g., <code>"machine learning"~3</code>) performs a proximity search, matching terms that appear within <em>N</em> words of each other.</li>
				<li><strong>Wildcards:</strong> The <code>*</code> placeholder (matching zero or more characters, e.g., <code>neuro*</code>) can be used within or at the end of terms for prefix or pattern matching.</li>
				<li><strong>Fielded search (authors, DOI, title, abstract):</strong> By default, searches check only titles and abstracts. To search by author or DOI, or to restrict keywords to a single text field, use the prefixes <code>authors:</code>, <code>doi:</code>, <code>title:</code>, or <code>abstract:</code> (e.g., <code>authors:Vergoulis</code>, <code>authors:"Thanasis Vergoulis"</code>, <code>doi:10.1145/3357384.3357850</code>, <code>title:transformer</code>). Simple keywords can be freely combined with prefixed clauses in the same query (e.g., <code>"machine learning" AND authors:Vergoulis</code>).</li>
				<li><strong>Researcher profile recommendations:</strong> When the entered keywords match one or more researcher profiles in <?= Html::a('BIP! Scholar', Url::to(['scholar/index']), ['class' => 'main-green']) ?>, BIP! Finder displays an extra recommendation banner above the results (separate from the publication result set) linking directly to those profiles.</li>
			</ul>
		</li>
		<li><strong>Filtering &amp; facet exploration:</strong> Users can refine search results using the collapsible <em>Filters</em> sidebar by:
			<ul>
				<li>Impact indicator classes (Top 0.01%, Top 0.1%, Top 1%, Top 10%, or All) for Popularity, Influence, Citation Count, and Impulse.</li>
				<li>Research product types (Publication, Dataset, Software, Other) and Open Access availability.</li>
				<li>NLM / PubMed publication types (e.g., <em>Systematic Review</em>, <em>Clinical Trial</em>, <em>Meta-Analysis</em>, <em>Randomized Controlled Trial</em>).</li>
				<li>Publication year range (Start Year and End Year) and auto-generated research Topics (OpenAlex concepts), complemented by an interactive overview of the top topics present in the results.</li>
			</ul>
		</li>
		<li><strong>Impact-based ranking:</strong> End-users can change the default ranking scheme for the results. An array of impact indicators (detailed <?= Html::a('here', Url::to(['site/indicators']), ['class' => 'main-green', 'target' => '_blank']) ?>), combined with keyword relevance, are among the options. This supports diverse literature exploration scenarios: for instance, a student drafting a survey on a topic may prioritise works with high <?= Html::a('influence', Url::to(['site/indicators']) . '#Influence', ['class' => 'main-green', 'target' => '_blank']) ?>, while an experienced researcher revisiting the same topic may prefer to focus on recent works with high <?= Html::a('popularity', Url::to(['site/indicators']) . '#Popularity', ['class' => 'main-green', 'target' => '_blank']) ?>. Registered users can also adjust in their <a href="#customise-bip-services-account" class="main-green">account settings</a> whether ordering uses <em>Combined (impact &amp; keywords)</em>, <em>Impact only</em>, or <em>Keywords only</em> relevance.</li>
	</ul>

	<p class='help-text'>
		The search results appear as a list of rows. Each row displays valuable metadata for the respective research product, impact badges, links to full text and related datasets/software, a bookmark menu to save and organise the work in <a href="#bip-library" class="main-green">BIP! Library</a>, and a comparison checkbox to inspect multiple works side by side. A snapshot of the search interface can be found below. 
	</p>

	<?= Html::img('@web/img/help/bip-finder-ui.png', ['alt' => 'BIP! Finder UI', 'class' => 'img-responsive screenshot center-block', 'width' => 630, 'height' => 345]) ?>

	<a href="#bip-finder-search-strategies" class="no-underline"><h4 id="bip-finder-search-strategies">Search strategies (export, translation &amp; saving to Library)</h4></a>

	<p class='help-text'>
		In BIP! Finder, a <strong>search strategy</strong> captures the complete specification of a search—the executed Boolean/keyword query together with all active filters (publication years, product types, Open Access availability, NLM types, topics, and impact tiers). Whenever a search returns results, two action buttons appear next to the search bar to support reproducible literature searches, systematic reviews, and ongoing monitoring:
	</p>

	<ul class="help-text">
		<li>
			<strong>Export &amp; translate search strategy (<i class="fa-solid fa-chess-knight" aria-hidden="true"></i>):</strong> Opens the <em>Export Search Strategy</em> dialog, designed to help researchers document their searches for systematic review methodology (aligned with <a href="https://www.prisma-statement.org/prisma-search" class="main-green" target="_blank">PRISMA-S</a>) or run equivalent searches across other bibliographic databases:
			<ul>
				<li><strong>Methods Record &amp; JSON export:</strong> Generates a structured plain-text report recording the database name, exact search timestamp (with UTC offset), total results retrieved, underlying OpenAIRE Graph version and index snapshot date, executed query, active filters, and ranking notes. Users can copy this record directly into a manuscript's methods section or download a machine-readable JSON file aligned with the <a href="https://doi.org/10.1002/cl2.1288" class="main-green" target="_blank">Haddaway et al. (2022)</a> schema.</li>
				<li><strong>Cross-database query translation:</strong> Automatically translates the BIP! Finder query and compatible filters into native query syntax for <strong>PubMed</strong>, <strong>OpenAlex (OQL)</strong>, <strong>Scopus</strong>, and <strong>Web of Science</strong>. Any database-specific adjustments or unsupported filters (such as BIP! citation impact tiers) are explicitly noted below the translated query.</li>
			</ul>
		</li>
		<li>
			<strong>Save results &amp; search strategy in BIP! Library (<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>, for registered users):</strong> When a search returns fewer than 3,000 results, registered users can save the entire result set—together with the search strategy that produced it—as a new list in <a href="#bip-library" class="main-green">BIP! Library</a> (all included works are also added to the user's bookmarks). From BIP! Library, the saved search strategy can be inspected, exported, or re-executed in BIP! Finder at any time to check for newly indexed publications.
		</li>
	</ul>

	<a href="#bip-finder-comb-ranking" class="no-underline"><h4 id="bip-finder-comb-ranking">How the combined ranking works</h4></a>

	<p class='help-text'>
		By default (when <strong>Result ranking</strong> in <a href="#customise-bip-services-account" class="main-green">account settings</a> is set to <strong>Combined (impact &amp; keywords)</strong>), ordering search results by any of the four citation-based impact indicators—<strong>Popularity</strong>, <strong>Influence</strong>, <strong>Citation Count</strong>, or <strong>Impulse</strong>—ranks works by combining how well they match your query with their scientific impact (selecting <strong>Year</strong> sorts strictly in reverse chronological order).
	</p>

	<p class='help-text'>
		To make textual relevance and citation impact directly comparable, each work in the current (filtered) result set receives two scores normalised to the range [0,&nbsp;1]:
	</p>

	<ul class="help-text">
		<li>
		<strong>Relevance (<var>R</var>)</strong>: the keyword relevance score computed by the search
		engine (Apache Solr, using the eDisMax query parser across titles and abstracts), divided by the highest relevance score in the
		result set, i.e., <var>R</var> = relevance / max&nbsp;relevance.
		</li>
		<li>
		<strong>Impact (<var>I</var>)</strong>: the work's value for the selected impact indicator divided by the highest value
		for that indicator in the result set, raised to the power of 1/4, i.e.,
		<var>I</var> = (impact / max&nbsp;impact)<sup>1/4</sup>.
		Taking the fourth root compresses the heavily right-skewed distribution of citation metrics so
		that a few outlier publications do not push all other works to near-zero scores.
		</li>
	</ul>

	<p class='help-text'>
		Results are then sorted in descending order using two keys:
	</p>
	<ol class="help-text">
		<li>
		<strong>Primary key — min(<var>I</var>, <var>R</var>)</strong>: the weaker of the two
		scores. Unlike a simple sum or average—where a heavily cited paper (<var>I</var>&nbsp;=&nbsp;1.0) that barely matches the query (<var>R</var>&nbsp;=&nbsp;0.1) could still rank near the top—using the minimum acts as a soft logical <code>AND</code>: a work ranks high only if it is <em>both</em> relevant to the query <em>and</em> impactful.
		</li>
		<li>
		<strong>Tie-breaker — max(<var>I</var>, <var>R</var>)</strong>: the stronger of the two
		scores. When two works share the same weaker score, the one that excels further in either relevance or impact is placed first.
		</li>
	</ol>
	
	<a href="#bip-finder-ai-summaries" class="no-underline"><h4 id="bip-finder-ai-summaries">AI-generated summaries (for registered users)</h4></a>

	<p class='help-text'>
		Registered BIP! Finder end-users who have enabled the AI assistant in their <a href="#customise-bip-services-account" class="main-green">account settings</a> have the option to ask for AI-generated summaries of the top search results. Click “Summarize top results” in the toolbar to open the dialog, choose the number of papers, style (concise or literature review), and model (defaults: top 5, concise, your Settings model), then click Summarize. A daily quota limits usage.    
	</p>

	<p class='help-text'>
		This feature offers an interesting use case: comparing summaries generated using different ranking schemes. For example, a substantial difference in the narrative between summaries based on <?= Html::a('popularity', Url::to(['site/indicators']) . '#Popularity', ['class' => 'main-green', 'target' => '_blank']) ?> versus <?= Html::a('influence', Url::to(['site/indicators']) . '#Influence', ['class' => 'main-green', 'target' => '_blank']) ?> ranking could indicate a shift in the prevailing literature's focus over time.
	</p>


	<a href="#bip-library" class="no-underline"><h3 id="bip-library">BIP! Library</h3></a>

	<a href="#bip-library-in-a-nutshell" class="no-underline"><h4 id="bip-library-in-a-nutshell">In a nutshell</h4></a>

	<p class='help-text'>
		<?= Html::a('BIP! Library', Url::to(['/library']), ['class' => 'main-green']) ?> is a personal research library service for organising and curating lists of works. It enables researchers to bookmark research works of interest, organise them into curated lists, enrich them with personal notes, tags, and reading status indicators, and share or discover public lists of works across the research community.
	</p>

	<a href="#bip-library-bookmarks" class="no-underline"><h4 id="bip-library-bookmarks">Bookmarks &amp; annotations</h4></a>

	<p class='help-text'>
		Signed-in users can bookmark any research work directly from search results in BIP! Finder, BIP! Spaces, or BIP! Scholar by clicking the bookmark icon (<i class="fa-regular fa-bookmark" aria-hidden="true"></i>) on a result card. In BIP! Finder and BIP! Library, clicking a bookmarked work's icon opens an <em>Organise in lists</em> menu, allowing you to assign the work to one or more lists—or create a new list on the spot—without leaving the page.
	</p>

	<p class='help-text'>
		All bookmarked works are accessible under <strong><?= Html::a('All bookmarks', Url::to(['/library/list']), ['class' => 'main-green']) ?></strong> in My Library, where you can enrich and explore your collection:
	</p>
	<ul class="help-text">
		<li><strong>Reading status:</strong> Track your progress on each work by setting its status to <em>Undefined</em>, <em>To Read</em>, <em>Reading</em>, or <em>Read</em>.</li>
		<li><strong>User-defined tags:</strong> Attach custom tags to categorise works according to your own projects, themes, or workflows.</li>
		<li><strong>Personal notes:</strong> Add rich-text notes to capture insights, summaries, or quotes for any bookmarked work. Personal notes are stored encrypted at rest and are visible only to you.</li>
		<li><strong>Faceted filtering &amp; visualisations:</strong> Filter your bookmarks (or any list) using the <em>Filters</em> sidebar by Topics, User-defined tags, Reading status, Open Access availability, and Work type. Interactive radar and doughnut charts (<i class="fa-solid fa-chart-pie" aria-hidden="true"></i>) let you visualise the distribution of topics, tags, and reading statuses across the collection.</li>
	</ul>

	<a href="#bip-library-lists" class="no-underline"><h4 id="bip-library-lists">Creating &amp; managing lists of works</h4></a>

	<p class='help-text'>
		Lists help you group bookmarked works into structured collections (e.g., to screen papers for a literature review, organise references for a project, or maintain a reading list). Note that every work in a list is also part of your <em>All bookmarks</em> collection. You can create a list in three ways:
	</p>
	<ul class="help-text">
		<li><strong>From My Library or the bookmark menu:</strong> Click <em>+ New list</em> in the <em>Bookmarks &amp; lists</em> sidebar of <?= Html::a('My Library', Url::to(['/library/list']), ['class' => 'main-green']) ?>, or use the <em>+ Add new list</em> option inside any paper's bookmark dropdown in BIP! Finder.</li>
		<li><strong>From filtered bookmarks:</strong> In <em>All bookmarks</em>, apply one or more filters in the sidebar (e.g., a specific tag or topic) and click <em>Create list from filtered papers</em> to populate a new list with all matching bookmarks.</li>
		<li><strong>From a BIP! Finder search strategy:</strong> Click the <em>Save results in a list in BIP! Library</em> (<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>) button next to the search box in BIP! Finder (available when a query returns fewer than 3,000 results). This creates a new list containing all matching works and attaches the underlying search strategy to the list.</li>
	</ul>

	<p class='help-text'>
		List owners can customise and manage each list using the controls in the list header:
	</p>
	<ul class="help-text">
		<li><strong>List settings (<i class="fa-solid fa-gear" aria-hidden="true"></i>):</strong> Edit the list's title, description (including an <em>Auto-generate with AI</em> option that synthesises an overview of the top works in the list), cover banner image, default sorting criterion (list order, publication year, or impact indicators), pagination size (20 to 200 papers per page), and an optional memorable URL suffix (slug).</li>
		<li><strong>Custom paper ordering (<i class="fa-solid fa-arrow-down-up-across-line" aria-hidden="true"></i>):</strong> Switch to reordering mode to arrange works in a custom sequence via drag-and-drop or quick-move actions (<em>Top</em>, <em>Bottom</em>, <em>Move to...</em>). Large lists automatically use a compact reordering view with a quick-find filter.</li>
		<li><strong>Inspecting &amp; re-running search strategies (<i class="fa-solid fa-chess-knight" aria-hidden="true"></i>):</strong> For lists created from BIP! Finder search results, click the chess-knight icon in the header to view, export, or translate the saved search strategy, or click <em>Search again in BIP! Finder</em> to re-execute the exact query and filters on the latest index.</li>
		<li><strong>Duplicating &amp; deleting (<i class="fa-solid fa-copy" aria-hidden="true"></i> / <i class="fa-solid fa-trash" aria-hidden="true"></i>):</strong> Copy an existing list into a new one or delete a list (deleting a list does not remove its papers from <em>All bookmarks</em>).</li>
	</ul>

	<a href="#bip-library-sharing" class="no-underline"><h4 id="bip-library-sharing">Sharing, discovering &amp; following lists</h4></a>

	<p class='help-text'>
		By default, new lists are private (<i class="fa-solid fa-lock" aria-hidden="true"></i>) and visible only to their owner. List owners can click the lock icon in the list header to make a list <strong>public</strong> (<i class="fa-solid fa-lock-open" aria-hidden="true"></i>) at any time:
	</p>
	<ul class="help-text">
		<li><strong>Exploring public lists:</strong> Public lists can be shared via their URL and are searchable by title or description from the <?= Html::a('BIP! Library', Url::to(['/library']), ['class' => 'main-green']) ?> landing page.</li>
		<li><strong>Saving lists from other researchers:</strong> When viewing another user's public list, registered users can click <em>+ Add to saved</em> to pin the list under the <strong>Saved lists</strong> section of their own Library sidebar for easy access. List owners can see how many other users have saved their public lists (<i class="fa-solid fa-users" aria-hidden="true"></i>).</li>
		<li><strong>RSS / Atom feeds (<i class="fa-solid fa-rss" aria-hidden="true"></i>):</strong> Every public list provides an Atom feed URL (accessible via the RSS icon in the list header) so colleagues and feed readers can follow updates to the list.</li>
	</ul>


	<a href="#bip-scholar" class="no-underline"><h3 id="bip-scholar">BIP! Scholar</h3></a>

	<a href="#bip-scholar-in-a-nutshell" class="no-underline"><h4 id="bip-scholar-in-a-nutshell">In a nutshell</h4></a>

	<p class='help-text'>
		BIP! Scholar enables researchers to create academic profiles showcasing their research activities and career achievements, enriched with contextual 
		information such as <a href="https://credit.niso.org/" class="main-green" target="_blank">CRediT</a> roles, indicators, and narratives.

		The platform provides a range of profile templates that go beyond traditional publication-based CVs, including track-record, narrative, and hybrid 
		formats, supporting more responsible and inclusive representations of research careers. Many templates can also be dynamically customised by viewers 
		to focus on specific topics, roles, or types of research activity. 

		Finally, research assessment experts, exploring new ways to assess and represent research contributions, can create and share their own profile 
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
		BIP! Scholar collects your works from the public items listed in your ORCID profile. Most works are matched to OpenAIRE Graph nodes using their PIDs. If a work is missing from your
		BIP! Scholar profile, please make sure that: it is listed in your ORCID profile; it is marked as a public item in ORCID; and its ORCID metadata include a DOI. If all of these
		conditions are met, the work may simply not have been indexed by the OpenAIRE Graph yet.
	</p>

	<p class='help-text'>
		Software without a DOI can still appear in your BIP! Scholar profile when BIP! can match its code repository. If a software work is missing, add or edit it in the Works section of your ORCID record as follows:
	</p>
	<ul class="help-text">
		<li>Log in at <a href="https://orcid.org/my-orcid" class="main-green" target="_blank" rel="noopener">orcid.org</a>, open <strong>Works</strong>, and choose <strong>+ Add</strong> then <strong>Add work manually</strong>. To update an existing entry, open that work and edit it.</li>
		<li>Set the work type to <strong>Software</strong>. BIP! Scholar uses the repository only for works of this type.</li>
		<li>Enter a title, and set the visibility to public.</li>
		<li>Put the code repository URL in the work <strong>Link</strong> field; the same URL can also be added as a work identifier: choose identifier type <strong>URL</strong>, enter the repository URL as the identifier value or identifier URL, and set the relationship to <strong>Self</strong>.</li>
		<li>If the software has a DOI, include that DOI as well. BIP! Scholar matches the DOI first, and uses the repository URL only when the DOI does not match a BIP! record.</li>
		<li>Click <strong>Save changes</strong>, then reopen your BIP! Scholar profile so the works are collected again.</li>
	</ul>
	<p class='help-text'>
		The repository URL has to belong to a software record already stored in BIP!. A link to a project page, a DOI page, or another website is not used for this match.
	</p>


	<a href="#bip-spaces" class="no-underline"><h3 id="bip-spaces">BIP! Spaces</h3></a>

	<a href="#bip-spaces-in-a-nutshell" class="no-underline"><h4 id="bip-spaces-in-a-nutshell">In a nutshell</h4></a>

	<p class='help-text'>
		Each BIP! Space is an academic search engine tailored for the needs of a specific organisation or community. More importantly, each space is connected with a knowledge base that encodes annotations related to the domain of interest determined by the organisation or community that owns it. A BIP! Space is created upon request (if you are interested, please send an email at <?= Html::mailto('bip@athenarc.gr', 'bip@athenarc.gr', ['class' => 'main-green']) ?>). 
	</p>

	<a href="#bip-spaces-search" class="no-underline"><h4 id="bip-spaces-search">Search</h4></a>

	<p class='help-text'>
		Each BIP! Space offers the same advanced search, filtering, ranking, and <a href="#bip-finder-search-strategies" class="main-green">search strategy</a> capabilities as <a href="#bip-finder-search" class="main-green">BIP! Finder</a>, tailored to research products (publications, datasets, software, etc.) within the space's domain of interest:
	</p>
	<ul class="help-text">
		<li>End-users can use keywords, Boolean operators (<code>AND</code>, <code>OR</code>, <code>NOT</code>, or <code>-</code> / <code>!</code> prefixes without a space before the excluded term, as well as parentheses), exact phrases (<code>"..."</code>), proximity operators (<code>"..."~N</code>), wildcards (<code>*</code>), and field prefixes (<code>title:</code>, <code>abstract:</code>, <code>authors:</code>, <code>doi:</code>) to search for a topic of interest. When configured for a space, synonym or acronym expansion suggestions are also offered below the search box.</li>
		<li>They can refine the search results by applying standard filters (e.g., impact indicator classes, research product types, Open Access availability, publication years, auto-generated topics) as well as space-specific filters such as data source providers and domain annotations.</li>
		<li>Finally, end-users can change the default ranking scheme for the results using citation-based impact indicators (detailed <?= Html::a('here', Url::to(['site/indicators']), ['class' => 'main-green', 'target' => '_blank']) ?>) combined with keyword relevance.</li>
	</ul>

	<p class='help-text'>
		The search results appear as a list of rows. Each row displays valuable metadata for the respective research product including predetermined annotations from the connected knowledge base. A snapshot of the respective search interface, with the top results displayed, can be found below. 
	</p>

	<?= Html::img('@web/img/help/bip-spaces-ui.png', ['alt' => 'BIP! Spaces UI', 'class' => 'img-responsive screenshot center-block', 'width' => 630, 'height' => 345]) ?>


	<a href="#bip-spaces-ai-summaries" class="no-underline"><h4 id="bip-spaces-ai-summaries">AI-generated summaries (for registered users)</h4></a>

	<p class='help-text'>
		Registered BIP! Space end-users have also the option to ask for AI-generated summaries of the top search results via the “Summarize top results” toolbar button. Open the dialog, adjust papers / style if needed (defaults: top 5, concise; AI model from account Settings), then click Summarize. A daily quota limits usage.
	</p>
	<p class='help-text'>
		This feature offers an interesting use case: comparing summaries generated using different ranking schemes. For example, a substantial difference in the narrative between summaries based on <?= Html::a('popularity', Url::to(['site/indicators']) . '#Popularity', ['class' => 'main-green', 'target' => '_blank']) ?> versus <?= Html::a('influence', Url::to(['site/indicators']) . '#Influence', ['class' => 'main-green', 'target' => '_blank']) ?> ranking could indicate a shift in the prevailing literature's focus over time.
	</p>

	<a href="#bip-spaces-feedback" class="no-underline"><h4 id="bip-spaces-feedback">Service feedback (for registered users, if enabled by the owner)</h4></a>

	<p class='help-text'>
		BIP! Space owners can enable the “Feedback Mode” to gather end-user input. This mode adds two distinct feedback mechanisms to the space:
	</p>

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
	</p>
	<ul class="help-text">
		<li>The styling of the space (e.g., logo, color schemes).</li>
		<li>The default search configuration (e.g., default ranking scheme and filters).</li>
	</ul>
	<p class='help-text'>
		Apart from that, the space owner can determine the knowledge base to be used for the annotations, as well as the set of annotations to be displayed in the results. Currently, all these configurations are made by the BIP! Services support team after consultation with the space owner. 
	</p>
		</div>
	</div>
</div>
