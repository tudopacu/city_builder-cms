<?php

use yii\db\Migration;
use yii\db\Query;

class m261217_000700_timed_building_upgrades extends Migration
{
    public function up()
    {
        if (!$this->db->getTableSchema('player_buildings', true)->getColumn('upgrade_level_id')) {
            $this->execute('ALTER TABLE player_buildings
                ADD upgrade_level_id INT NULL,
                ADD upgrade_finishes_at BIGINT NULL,
                ADD upgrade_population_reserved INT NOT NULL DEFAULT 0,
                ADD INDEX idx_building_upgrade_due (upgrade_finishes_at),
                ADD FOREIGN KEY (upgrade_level_id) REFERENCES building_levels (id),
                ADD CHECK ((upgrade_level_id IS NULL) = (upgrade_finishes_at IS NULL))');
        }
        if (!$this->db->getTableSchema('player_inventories', true)->getColumn('upgrade_capacity_limit')) {
            $this->addColumn('player_inventories', 'upgrade_capacity_limit', $this->integer()->null());
        }
        if (!$this->db->getTableSchema('player_building_productions', true)->getColumn('output_quantity')) {
            $this->addColumn('player_building_productions', 'output_quantity', $this->integer()->null());
        }

        // Other first-age upgrades already have materials and durations in the level catalog.
        $this->db->transaction(function () {
            foreach ([2 => ['Cobbles' => 6, 'Sharp Flakes' => 2], 3 => ['Branches' => 8, 'Sharp Flakes' => 3]] as $level => $costs) {
                $target = (new Query())->select(['l.id', 'b.age_id'])->from(['l' => 'building_levels'])
                    ->innerJoin(['b' => 'buildings'], 'b.id = l.building_id')->innerJoin(['a' => 'ages'], 'a.id = b.age_id')
                    ->where(['a.name' => 'Early Hominin Age', 'b.name' => 'Storage Pit', 'l.level' => $level])->one($this->db);
                if (!$target) {
                    throw new RuntimeException("Missing Storage Pit level $level.");
                }
                if ((new Query())->from('building_level_costs')->where(['building_level_id' => $target['id']])->exists($this->db)) {
                    continue;
                }
                foreach ($costs as $name => $amount) {
                    $item = (new Query())->select('id')->from('items')->where(['age_id' => $target['age_id'], 'name' => $name])->scalar($this->db);
                    if ($item === false) {
                        throw new RuntimeException("Missing upgrade material $name.");
                    }
                    $this->insert('building_level_costs', ['building_level_id' => $target['id'], 'item_id' => $item, 'quantity' => $amount]);
                }
            }
        });
    }

    public function down()
    {
        return false;
    }
}
