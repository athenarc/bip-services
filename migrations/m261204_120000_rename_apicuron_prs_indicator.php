<?php

use yii\db\Migration;

/**
 * Renames "APICURON Pull Requests" → "Software Pull Requests".
 * APICURON remains credited via a link in the indicator description.
 */
class m261204_120000_rename_apicuron_prs_indicator extends Migration
{
    private const OLD_NAME = 'APICURON Pull Requests';

    private const NEW_NAME = 'Software Pull Requests';

    public function safeUp()
    {
        $this->update(
            '{{%indicators}}',
            [
                'name' => self::NEW_NAME,
                'intuition' => '<p>The number of software pull requests of this researcher recorded in <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a>.</p>',
                'parameters' => '<p>Researcher ORCID; software works with a code repository URL.</p>',
                'calculation' => '<p>Unique <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a> activity URIs that refer to pull or merge requests, matched to the researcher\'s software code repositories via normalised repository URLs.</p>',
                'limitations' => '<p>Only public <a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a> reports are counted. Matching depends on code-repository URLs being present and aligned with activity entity URLs.</p>',
                'references' => '<p><a href="https://apicuron.org" target="_blank" rel="noopener" class="main-green">APICURON</a></p>',
            ],
            ['name' => self::OLD_NAME, 'level' => 'Researcher']
        );
    }

    public function safeDown()
    {
        $this->update(
            '{{%indicators}}',
            [
                'name' => self::OLD_NAME,
                'intuition' => '<p>The number of pull requests recorded in <a href="https://apicuron.org" target="_blank" rel="noopener">APICURON</a> for software works in the linked contributions list.</p>',
                'calculation' => '<p>Unique APICURON activity URIs that refer to GitHub pull requests, matched to software code repositories via normalised GitHub URLs, then summed across software in the linked list.</p>',
                'limitations' => '<p>Only public APICURON reports are counted. Matching depends on code-repository URLs being present and aligned with APICURON resource URIs. Non-GitHub repositories are not matched.</p>',
                'references' => '<p><a href="https://apicuron.org" target="_blank" rel="noopener">APICURON</a></p>',
            ],
            ['name' => self::NEW_NAME, 'level' => 'Researcher']
        );
    }
}
