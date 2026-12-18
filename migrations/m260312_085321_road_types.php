<?php

use yii\db\Migration;

class m260312_085321_road_types extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%road_types}}', [
            'id' => $this->primaryKey(),
            'age_id' => $this->integer()->notNull(),
            'name' => $this->string(),
            'type' => $this->string()->notNull(),
            'image_url' => $this->string(),
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime(),
            'CONSTRAINT `fk-road_types-age_id` FOREIGN KEY (age_id) REFERENCES {{%ages}} (id) ON DELETE RESTRICT ON UPDATE CASCADE',
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%road_types}}');
    }
}
