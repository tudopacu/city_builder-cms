<?php

use yii\db\Migration;
use yii\db\Query;

class m261217_000400_price_early_hominin_research_in_materials extends Migration
{
    // Ordinary studies use starter supplies and materials produced along their own branch.
    // The final gathering can draw on the food, clothing and pigments of the entire settlement.
    private const COSTS = [
        'Stone Flaking' => ['Cobbles' => 6, 'Branches' => 2],
        'Flake Knapping' => ['Cobbles' => 5, 'Branches' => 2],
        'Fire Control' => ['Branches' => 7, 'Cobbles' => 2],
        'Hearth Cooking' => ['Wild Berries' => 8, 'Branches' => 4],
        'Stone Architecture' => ['Cobbles' => 15, 'Branches' => 4],
        'Scavenging Tactics' => ['Sharp Flakes' => 4, 'Wild Berries' => 5],
        'Carcass Tracking' => ['Wild Berries' => 7, 'Sharp Flakes' => 3],
        'Meat Dressing' => ['Carcass' => 8, 'Sharp Flakes' => 4],
        'Hide Removal' => ['Carcass' => 10, 'Sharp Flakes' => 5],
        'Bone Recovery' => ['Carcass' => 12, 'Sharp Flakes' => 4],
        'Symmetrical Tools' => ['Bone & Antler' => 12, 'Cobbles' => 5, 'Sharp Flakes' => 3],
        'Bifacial Knapping' => ['Bone & Antler' => 15, 'Cobbles' => 5, 'Sharp Flakes' => 5],
        'Woodworking' => ['Handaxes' => 30, 'Bone & Antler' => 14, 'Branches' => 9],
        'Hide-Working' => ['Raw Hides' => 10, 'Carcass' => 11, 'Sharp Flakes' => 5],
        'Hide Curing' => ['Raw Hides' => 14, 'Branches' => 5],
        'Meat Drying' => ['Raw Meat' => 25, 'Branches' => 5],
        'Insulated Shelters' => ['Raw Hides' => 12, 'Branches' => 3, 'Sharp Flakes' => 5],
        'Pigment Discovery' => ['Cobbles' => 1, 'Wild Berries' => 9],
        'Ochre Prospecting' => ['Wild Berries' => 12, 'Raw Meat' => 16, 'Sharp Flakes' => 3],
        'Pigment Grinding' => ['Red Ochre' => 26, 'Cobbles' => 2, 'Raw Hides' => 5],
        'Ritual Painting' => ['Ochre Pigment' => 26, 'Red Ochre' => 15],
        'Symbolic Thought' => ['Ochre Pigment' => 14, 'Cooked Meat' => 40, 'Dried Meat' => 40, 'Cured Hides' => 40, 'Handaxes' => 11],
    ];

    public function up()
    {
        $this->db->transaction(function () {
            $this->db->createCommand('SELECT id FROM ages ORDER BY id FOR UPDATE')->queryColumn();
            $age = (new Query())->select('id')->from('ages')->where(['name' => 'Early Hominin Age'])->scalar($this->db);
            $items = (new Query())->select(['id', 'name'])->from('items')->where(['age_id' => $age])->indexBy('name')->column($this->db);
            $studies = (new Query())->select(['id', 'name'])->from('researches')->where(['age_id' => $age])->indexBy('name')->column($this->db);
            foreach (self::COSTS as $name => $costs) {
                if (!isset($studies[$name])) {
                    throw new RuntimeException("Missing first-age study: $name");
                }
                $id = $studies[$name];
                $this->delete('research_additional_costs', ['research_id' => $id]);
                foreach ($costs as $material => $quantity) {
                    if (!isset($items[$material])) {
                        throw new RuntimeException("Missing first-age material: $material");
                    }
                    if ($material === array_key_first($costs)) {
                        $this->update('researches', ['cost_item_id' => $items[$material], 'cost_quantity' => $quantity], ['id' => $id]);
                    } else {
                        $this->insert('research_additional_costs', ['research_id' => $id, 'item_id' => $items[$material], 'quantity' => $quantity]);
                    }
                }
            }

            if (isset($items['Knowledge'])) {
                $this->retireCurrency($items['Knowledge'], $items['Wild Berries'], $items['Ochre Pigment']);
            }
        });

        if (getenv('REDIS_HOST')) {
            $config = require __DIR__ . '/../config/redis.php';
            $redis = Yii::createObject($config + ['connectionTimeout' => 2, 'dataTimeout' => 2]);
            $redis->executeCommand('DEL', ['v2:buildings:all', 'v2:items:all']);
            $redis->close();
        }
    }

    private function retireCurrency(int $currency, int $berries, int $pigment): void
    {
        // Preserve the quantities of already gathered supplies in each storehouse.
        $this->execute('INSERT INTO player_inventory_items (player_inventory_id, item_id, quantity)
            SELECT stock.player_inventory_id, :berries, stock.quantity FROM player_inventory_items stock WHERE stock.item_id = :currency
            ON DUPLICATE KEY UPDATE quantity = player_inventory_items.quantity + stock.quantity',
            [':berries' => $berries, ':currency' => $currency]);
        // A running or collectable job keeps its building, status and finish time.
        $this->execute('UPDATE player_building_productions j
            JOIN building_productions old ON old.id = j.building_production_id
            JOIN building_productions replacement ON replacement.building_id = old.building_id
                AND replacement.item_id IN (:berries, :pigment)
            SET j.building_production_id = replacement.id WHERE old.item_id = :currency',
            [':berries' => $berries, ':pigment' => $pigment, ':currency' => $currency]);
        if ((new Query())->from(['j' => 'player_building_productions'])
            ->innerJoin(['p' => 'building_productions'], 'p.id = j.building_production_id')
            ->where(['p.item_id' => $currency])->exists($this->db)) {
            throw new RuntimeException('An active production has no replacement at its building.');
        }
        // Custom studies outside the seeded tree keep their quantities and duration.
        $this->update('researches', ['cost_item_id' => $berries], ['cost_item_id' => $currency]);
        $this->delete('items', ['id' => $currency]);
    }

    public function down()
    {
        return false;
    }
}
