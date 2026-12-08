<?php

use yii\db\Migration;

/**
 * Adds "APICURON Pull Requests" as a Researcher / Productivity indicator
 * so it can be enabled like other Productivity indicators on Scholar templates.
 * Also drops element_indicators.show_apicuron_data (selection of this indicator
 * replaces that flag). Contributions lists keep show_apicuron_data.
 */
class m261203_180000_add_apicuron_pull_requests_indicator extends Migration
{
    private const NAME = 'APICURON Pull Requests';

    public function safeUp()
    {
        $exists = (new \yii\db\Query())
            ->from('{{%indicators}}')
            ->where(['name' => self::NAME, 'level' => 'Researcher'])
            ->exists();

        if (! $exists) {
            $this->insert('{{%indicators}}', [
                'name' => self::NAME,
                'level' => 'Researcher',
                'semantics' => 'Productivity',
                'intuition' => '<p>The number of pull requests recorded in <a href="https://apicuron.org" target="_blank" rel="noopener">APICURON</a> for software works in the linked contributions list.</p>',
                'parameters' => '<p>Researcher ORCID; software works with a GitHub code repository in the linked contributions list.</p>',
                'calculation' => '<p>Unique APICURON activity URIs that refer to GitHub pull requests, matched to software code repositories via normalised GitHub URLs, then summed across software in the linked list.</p>',
                'limitations' => '<p>Only public APICURON reports are counted. Matching depends on code-repository URLs being present and aligned with APICURON resource URIs. Non-GitHub repositories are not matched.</p>',
                'availability' => '<p>Available for Scholar profile Indicators elements when enabled in the template.</p>',
                'code' => null,
                'references' => '<p><a href="https://apicuron.org" target="_blank" rel="noopener">APICURON</a></p>',
            ]);
        }

        $table = $this->db->schema->getTableSchema('{{%element_indicators}}', true);

        if ($table !== null && isset($table->columns['show_apicuron_data'])) {
            $this->dropColumn('{{%element_indicators}}', 'show_apicuron_data');
        }
    }

    public function safeDown()
    {
        $table = $this->db->schema->getTableSchema('{{%element_indicators}}', true);

        if ($table !== null && ! isset($table->columns['show_apicuron_data'])) {
            $this->addColumn(
                '{{%element_indicators}}',
                'show_apicuron_data',
                $this->boolean()->notNull()->defaultValue(0)
            );
        }

        $this->delete('{{%indicators}}', ['name' => self::NAME, 'level' => 'Researcher']);
    }
}
