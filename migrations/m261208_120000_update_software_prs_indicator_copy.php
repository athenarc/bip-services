<?php

use yii\db\Migration;

/**
 * Clarifies Software Pull Requests texts: researcher's software PRs in APICURON,
 * without referring to a linked contributions list.
 */
class m261208_120000_update_software_prs_indicator_copy extends Migration
{
    private const NAME = 'Software Pull Requests';

    public function safeUp()
    {
        $this->update(
            '{{%indicators}}',
            [
                'intuition' => '<p>The number of software pull requests of this researcher recorded in <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a>.</p>',
                'parameters' => '<p>Researcher ORCID; software works with a code repository URL.</p>',
                'calculation' => '<p>Unique <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a> activity URIs that refer to pull or merge requests, matched to the researcher\'s software code repositories via normalised repository URLs.</p>',
                'limitations' => '<p>Only public <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a> reports are counted. Matching depends on code-repository URLs being present and aligned with activity entity URLs.</p>',
            ],
            ['name' => self::NAME, 'level' => 'Researcher']
        );
    }

    public function safeDown()
    {
        $this->update(
            '{{%indicators}}',
            [
                'intuition' => '<p>The number of software pull requests recorded in <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a> for works in the linked contributions list.</p>',
                'parameters' => '<p>Researcher ORCID; software works with a GitHub code repository in the linked contributions list.</p>',
                'calculation' => '<p>Unique <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a> activity URIs that refer to GitHub pull requests, matched to software code repositories via normalised GitHub URLs, then summed across software in the linked list.</p>',
                'limitations' => '<p>Only public <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a> reports are counted. Matching depends on code-repository URLs being present and aligned with APICURON resource URIs. Non-GitHub repositories are not matched.</p>',
            ],
            ['name' => self::NAME, 'level' => 'Researcher']
        );
    }
}
