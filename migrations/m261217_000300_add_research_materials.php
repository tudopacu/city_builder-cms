<?php

use yii\db\Migration;

class m261217_000300_add_research_materials extends Migration
{
    public function up()
    {
        // The required first cost remains on researches, including for existing single-item studies.
        $this->createTable('research_additional_costs', [
            'research_id' => $this->integer()->notNull(),
            'item_id' => $this->integer()->notNull(),
            'quantity' => $this->integer()->notNull(),
            'PRIMARY KEY (research_id, item_id)',
            'FOREIGN KEY (research_id) REFERENCES researches (id) ON DELETE CASCADE',
            'FOREIGN KEY (item_id) REFERENCES items (id)',
            'CHECK (quantity > 0)',
        ]);
    }

    public function down()
    {
        return false; // Removing configured materials would silently reduce prices.
    }
}
