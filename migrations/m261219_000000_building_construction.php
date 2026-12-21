<?php

use yii\db\Migration;
use yii\db\Query;

class m261219_000000_building_construction extends Migration
{
    public function safeUp()
    {
        $age = (new Query())->select('id')->from('{{%ages}}')
            ->where(['name' => 'Early Hominin Age'])->scalar($this->db);
        if ($age === false) {
            throw new RuntimeException('Early Hominin Age is missing.');
        }

        $this->createTable('{{%construction_sites}}', [
            'id' => $this->primaryKey(),
            'age_id' => $this->integer()->notNull(),
            'x' => $this->smallInteger()->unsigned()->notNull(),
            'y' => $this->smallInteger()->unsigned()->notNull(),
            'image_url' => $this->string()->notNull(),
            'UNIQUE (age_id, x, y)',
            'CHECK (x > 0 AND y > 0)',
            'FOREIGN KEY (age_id) REFERENCES {{%ages}} (id) ON DELETE CASCADE',
        ]);
        $rows = [];
        foreach ([[2, 2], [2, 3], [3, 2]] as [$x, $y]) {
            $rows[] = [$age, $x, $y, "/images/construction_sites/early_hominin/{$x}x{$y}.png"];
        }
        $this->batchInsert('{{%construction_sites}}', ['age_id', 'x', 'y', 'image_url'], $rows);

        // A null deadline keeps existing villages fully built.
        $this->addColumn('{{%player_buildings}}', 'construction_finishes_at', $this->bigInteger()->null());
    }

    public function safeDown()
    {
        $this->dropColumn('{{%player_buildings}}', 'construction_finishes_at');
        $this->dropTable('{{%construction_sites}}');
    }
}
