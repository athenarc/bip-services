<?php

use yii\db\Migration;

/**
 * Adds Work-level Impact indicator "Indirect Citation Count" (ICC) for software.
 */
class m261215_160000_add_indirect_citation_count_indicator extends Migration {
    private const NAME = 'Indirect Citation Count';

    public function safeUp() {
        $exists = (new \yii\db\Query())
            ->from('{{%indicators}}')
            ->where(['name' => self::NAME, 'level' => 'Work'])
            ->exists();

        if ($exists) {
            return;
        }

        $this->insert('{{%indicators}}', [
            'name' => self::NAME,
            'level' => 'Work',
            'semantics' => 'Impact',
            'intuition' => '<p>This indicator reflects the impact of research software via the publications associated with it. It sums the citation counts of those publications (for example works linked by DOI), counting each underlying publication only once per software artefact.</p>',
            'parameters' => '<p>Software work; linked publications associated with the software (e.g. via DOIs).</p>',
            'calculation' => '<p>Indirect Citation Count (ICC) is the sum of the citation counts of distinct publications associated with the software artefact. Each linked publication contributes its citation count at most once.</p>',
            'limitations' => '<p>Depends on associations between the software and publications being available and correct. Missing or incomplete links undercount impact. ICC is not directly comparable to the citation count of a single publication.</p>',
            'availability' => '<p>Shown for software records that have a value in software metadata.</p>',
            'code' => '<p>Implemented as part of BIP! Ranker’s artefact impact indicators (<code>indirect_citations</code>).</p>',
            'references' => '<p><a href="https://github.com/athenarc/bip-ranker" target="_blank" rel="noopener" class="main-green">BIP! Ranker</a></p>',
        ]);
    }

    public function safeDown() {
        $this->delete('{{%indicators}}', ['name' => self::NAME, 'level' => 'Work']);
    }
}
