<?php

use yii\db\Migration;

class m260131_132500_building_productions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%building_productions}}', [
            'id' => $this->primaryKey(),
            'building_id' => $this->integer()->notNull(),
            'item_id' => $this->integer()->notNull(),
            'production_time_seconds' => $this->integer()->notNull(),
            'quantity' => $this->integer()->notNull()->defaultValue(1),
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime(),
        ], 'AUTO_INCREMENT=17'); // Published production IDs run through 15 and 16 is retired.

        $this->addForeignKey(
            'fk-building_productions-building_id',
            '{{%building_productions}}',
            'building_id',
            '{{%buildings}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-building_productions-item_id',
            '{{%building_productions}}',
            'item_id',
            '{{%items}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->createIndex(
            'idx-building_productions-building_id',
            '{{%building_productions}}',
            'building_id'
        );

        $this->createIndex(
            'idx-building_productions-item_id',
            '{{%building_productions}}',
            'item_id'
        );

        $this->createTable('{{%building_level_outputs}}', [
            'building_level_id' => $this->integer()->notNull(),
            'building_production_id' => $this->integer()->notNull(),
            'recipe_id' => $this->integer(),
            'quantity' => $this->integer()->notNull(),
            'PRIMARY KEY (building_level_id, building_production_id)',
            'FOREIGN KEY (building_level_id) REFERENCES {{%building_levels}} (id) ON DELETE CASCADE',
            'FOREIGN KEY (building_production_id) REFERENCES {{%building_productions}} (id) ON DELETE CASCADE',
            'FOREIGN KEY (recipe_id) REFERENCES {{%item_recipes}} (id) ON DELETE CASCADE',
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%building_level_outputs}}');
        $this->dropTable('{{%building_productions}}');
    }
}
