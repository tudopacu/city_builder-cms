<?php

use yii\db\Migration;

class m261217_000000_research extends Migration
{
    public function up()
    {
        if (!$this->db->getTableSchema('{{%researches}}', true)) {
            $this->createTable('{{%researches}}', [
                'id' => $this->primaryKey(),
                'name' => $this->string()->notNull(),
                'age_id' => $this->integer()->notNull(),
                'parent_id' => $this->integer(),
                'branch_slot' => $this->integer(),
                'building_level_id' => $this->integer()->unique(),
                'item_id' => $this->integer()->unique(),
                'cost_item_id' => $this->integer()->notNull(),
                'cost_quantity' => $this->integer()->notNull(),
                'duration_seconds' => $this->integer()->notNull(),
                // A null slot is the age final. Normal nodes occupy one of three
                // slots under their parent, including the roots of the next age.
                'parent_key' => 'INT GENERATED ALWAYS AS (COALESCE(parent_id, 0)) STORED',
                'final_age' => 'INT GENERATED ALWAYS AS (IF(branch_slot IS NULL, age_id, NULL)) STORED',
                'UNIQUE (final_age)',
                'UNIQUE (age_id, parent_key, branch_slot)',
                'UNIQUE (id, age_id)',
                'FOREIGN KEY (age_id) REFERENCES {{%ages}} (id)',
                'FOREIGN KEY (parent_id, age_id) REFERENCES {{%researches}} (id, age_id)',
                'FOREIGN KEY (building_level_id) REFERENCES {{%building_levels}} (id)',
                'FOREIGN KEY (item_id) REFERENCES {{%items}} (id)',
                'FOREIGN KEY (cost_item_id) REFERENCES {{%items}} (id)',
                'CHECK (duration_seconds > 0 AND cost_quantity > 0)',
                'CHECK ((branch_slot IS NULL AND parent_id IS NULL AND building_level_id IS NULL AND item_id IS NULL)
                    OR (branch_slot IS NOT NULL AND branch_slot BETWEEN 1 AND 3
                        AND ((building_level_id IS NOT NULL) + (item_id IS NOT NULL)) = 1))',
            ]);
        }
        if (!$this->db->getTableSchema('{{%player_researches}}', true)) {
            $this->createTable('{{%player_researches}}', [
                'player_id' => $this->integer()->notNull(),
                'research_id' => $this->integer()->notNull(),
                'started_at' => $this->bigInteger()->notNull(),
                'finishes_at' => $this->bigInteger()->notNull(),
                'next_age_id' => $this->integer(),
                'completed_at' => $this->bigInteger(),
                'PRIMARY KEY (player_id, research_id)',
                'INDEX (player_id, completed_at, finishes_at)',
                'FOREIGN KEY (player_id) REFERENCES {{%players}} (id) ON DELETE CASCADE',
                'FOREIGN KEY (research_id) REFERENCES {{%researches}} (id)',
                'FOREIGN KEY (next_age_id) REFERENCES {{%ages}} (id)',
            ]);
        }

        if (!$this->db->getTableSchema('{{%research_additional_costs}}', true)) {
            $this->createTable('{{%research_additional_costs}}', [
                'research_id' => $this->integer()->notNull(),
                'item_id' => $this->integer()->notNull(),
                'quantity' => $this->integer()->notNull(),
                'PRIMARY KEY (research_id, item_id)',
                'FOREIGN KEY (research_id) REFERENCES {{%researches}} (id) ON DELETE CASCADE',
                'FOREIGN KEY (item_id) REFERENCES {{%items}} (id)',
                'CHECK (quantity > 0)',
            ]);
        }
    }

    public function down()
    {
        $this->dropTable('{{%research_additional_costs}}');
        $this->dropTable('{{%player_researches}}');
        $this->dropTable('{{%researches}}');
    }
}
