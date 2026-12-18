<?php

use yii\db\Migration;

class m260123_201400_items extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%items}}', [
            'id' => $this->primaryKey(),
            'age_id' => $this->integer()->notNull(),
            'name' => $this->string()->notNull(),
            'description' => $this->text(),
            'type' => $this->string(50)->notNull(),
            'image_url' => $this->string(),
            'is_tradeable' => $this->boolean()->notNull()->defaultValue(true),
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime(),
            'CONSTRAINT `fk-items-age_id` FOREIGN KEY (age_id) REFERENCES {{%ages}} (id) ON DELETE RESTRICT ON UPDATE CASCADE',
        ], 'AUTO_INCREMENT=16'); // IDs 1–14 belong to the seed and 15 is retired.

        $this->createIndex(
            'idx_items_type',
            '{{%items}}',
            'type'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%items}}');
    }
}
