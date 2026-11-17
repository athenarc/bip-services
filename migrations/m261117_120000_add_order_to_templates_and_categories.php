<?php

use yii\db\Migration;

/**
 * Adds a manual sort order to profile template categories and templates.
 *
 * Existing rows keep their current order (by id): categories are numbered 1..n,
 * templates are numbered 1..n within each category.
 */
class m261117_120000_add_order_to_templates_and_categories extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%profile_template_categories}}', 'order', $this->integer()->notNull()->defaultValue(0)->comment('Manual sort order'));
        $this->addColumn('{{%templates}}', 'order', $this->integer()->notNull()->defaultValue(0)->comment('Manual sort order within the category'));

        $categoryIds = (new \yii\db\Query())
            ->select('id')
            ->from('{{%profile_template_categories}}')
            ->orderBy(['id' => SORT_ASC])
            ->column($this->db);

        foreach ($categoryIds as $index => $id) {
            $this->update('{{%profile_template_categories}}', ['order' => $index + 1], ['id' => $id]);
        }

        $templates = (new \yii\db\Query())
            ->select(['id', 'profile_template_category_id'])
            ->from('{{%templates}}')
            ->orderBy(['profile_template_category_id' => SORT_ASC, 'id' => SORT_ASC])
            ->all($this->db);

        $positions = [];

        foreach ($templates as $template) {
            $categoryId = (int) $template['profile_template_category_id'];
            $positions[$categoryId] = ($positions[$categoryId] ?? 0) + 1;
            $this->update('{{%templates}}', ['order' => $positions[$categoryId]], ['id' => $template['id']]);
        }
    }

    public function safeDown()
    {
        $this->dropColumn('{{%templates}}', 'order');
        $this->dropColumn('{{%profile_template_categories}}', 'order');
    }
}
