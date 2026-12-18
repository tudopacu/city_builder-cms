<?php

use yii\db\Migration;

class m260310_123105_player_building_productions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%player_building_productions}}', [
            'id' => $this->bigPrimaryKey(),
            'player_id' => $this->integer()->notNull(),
            'player_building_id' => $this->integer()->notNull(),
            'building_production_id' => $this->integer()->notNull(),
            'end_time' => $this->dateTime()->notNull(),
            'status' => "ENUM('PENDING','DONE','COLLECTED') NOT NULL DEFAULT 'PENDING'",
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime(),
            'output_quantity' => $this->integer(),
        ]);

        $this->addForeignKey(
            'fk_bcp_player',
            '{{%player_building_productions}}',
            'player_id',
            '{{%players}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk_bcp_player_building',
            '{{%player_building_productions}}',
            'player_building_id',
            '{{%player_buildings}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk_bcp_building_production',
            '{{%player_building_productions}}',
            'building_production_id',
            '{{%building_productions}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->createIndex(
            'idx_bcp_player',
            '{{%player_building_productions}}',
            'player_id'
        );

        $this->createIndex(
            'idx_bcp_player_building',
            '{{%player_building_productions}}',
            'player_building_id'
        );

        $this->createIndex(
            'idx_bcp_building_production',
            '{{%player_building_productions}}',
            'building_production_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk_bcp_player', '{{%player_building_productions}}');
        $this->dropForeignKey('fk_bcp_player_building', '{{%player_building_productions}}');
        $this->dropForeignKey('fk_bcp_building_production', '{{%player_building_productions}}');
        $this->dropTable('{{%player_building_productions}}');
    }
}
