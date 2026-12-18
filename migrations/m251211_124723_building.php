<?php

use yii\db\Migration;

class m251211_124723_building extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%buildings}}', [
            'id' => $this->primaryKey(),
            'age_id' => $this->integer()->notNull(),
            'name' => $this->string()->notNull(),
            'image_url' => $this->string(),
            'description' => $this->text(),
            'width' => $this->integer()->notNull(),
            'length' => $this->integer()->notNull(),
            'building_category_id' => $this->integer()->notNull(),
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime(),
            'CONSTRAINT `fk-buildings-age_id` FOREIGN KEY (age_id) REFERENCES {{%ages}} (id) ON DELETE RESTRICT ON UPDATE CASCADE',
        ]);

        $this->addForeignKey(
            'fk-buildings-building_category_id',
            '{{%buildings}}',
            'building_category_id',
            '{{%building_categories}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%buildings}}');
    }
}
