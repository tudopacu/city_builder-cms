<?php

use yii\db\Migration;
use yii\db\Query;

class m261217_000600_early_hominin_storage_pit extends Migration
{
    private const BASE_CAPACITY = 20;
    private const ART = '/images/buildings/early_hominin/';

    public function up()
    {
        $this->db->transaction(function () {
            // Serialize with research, upgrades, construction and removal before reading the catalog.
            foreach (['ages', 'players', 'maps'] as $table) {
                $this->db->createCommand("SELECT id FROM $table ORDER BY id FOR UPDATE")->queryColumn();
            }
            $age = $this->id('ages', ['name' => 'Early Hominin Age']);
            $shelter = $this->id('buildings', ['age_id' => $age, 'name' => 'Brush Windbreak']);
            $housing = (new Query())->select('id')->from('building_categories')->where(['name' => 'Housing'])->orderBy('id')->scalar($this->db);
            if ($housing === false) {
                $housing = $this->addRow('building_categories', ['name' => 'Housing']);
            }
            // The data transaction may already have committed if Redis was unavailable on the first run.
            if ((new Query())->from('buildings')->where(['id' => $shelter, 'building_category_id' => $housing])->exists($this->db)
                && (new Query())->from('building_levels l')->innerJoin('buildings b', 'b.id = l.building_id')
                    ->where(['b.age_id' => $age, 'b.name' => 'Storage Pit', 'l.level' => 3,
                        'l.image_url' => self::ART . 'covered_storage_pit.png'])->exists($this->db)) {
                return;
            }

            $pit = $this->addRow('buildings', [
                'name' => 'Storage Pit', 'age_id' => $age,
                'building_category_id' => $this->id('building_categories', ['name' => 'Storage']),
                'description' => 'An earthen cache for gathered goods. Lining and covering the pit increase its capacity.',
                'width' => 2, 'length' => 2, 'image_url' => self::ART . 'storage_pit.png',
            ]);
            $base = $this->addLevel($pit, 1, 'Storage Pit', self::BASE_CAPACITY, 'storage_pit');
            $lined = $this->addLevel($pit, 2, 'Lined Storage Pit', 30, 'lined_storage_pit');
            $covered = $this->addLevel($pit, 3, 'Covered Storage Pit', 40, 'covered_storage_pit');

            $flaking = $this->id('researches', ['age_id' => $age, 'name' => 'Flake Knapping']);
            $lining = $this->addStudy($age, 'Pit Lining', $flaking, 2, $lined, 60, ['Cobbles' => 5, 'Sharp Flakes' => 2]);
            $this->addStudy($age, 'Cache Covering', $lining, 1, $covered, 90, ['Branches' => 7, 'Sharp Flakes' => 3]);

            $this->moveShelterGoods($shelter, $pit, $base);
            $this->update('building_levels', ['capacity' => 0], ['building_id' => $shelter]);
            $this->update('buildings', ['building_category_id' => $housing], ['id' => $shelter]);
        });

        if (getenv('REDIS_HOST')) {
            $config = require __DIR__ . '/../config/redis.php';
            $redis = Yii::createObject($config + ['connectionTimeout' => 2, 'dataTimeout' => 2]);
            $redis->executeCommand('DEL', ['v2:buildings:all', 'v3:buildings:all']);
            $redis->close();
        }
    }

    private function id(string $table, array $where): int
    {
        $id = (new Query())->select('id')->from($table)->where($where)->orderBy('id')->scalar($this->db);
        if ($id === false) {
            throw new RuntimeException("Missing $table entry: " . json_encode($where));
        }
        return (int)$id;
    }

    private function addRow(string $table, array $values): int
    {
        $this->insert($table, $values);
        return (int)$this->db->getLastInsertID();
    }

    private function addLevel(int $pit, int $level, string $name, int $capacity, string $sprite): int
    {
        return $this->addRow('building_levels', [
            'building_id' => $pit, 'level' => $level, 'name' => $name, 'build_time_seconds' => 30 * $level,
            'capacity' => $capacity, 'population_capacity' => 0, 'population_cost' => 0,
            'image_url' => self::ART . $sprite . '.png',
        ]);
    }

    private function addStudy(int $age, string $name, int $parent, int $slot, int $reward, int $seconds, array $costs): int
    {
        $material = array_key_first($costs);
        $study = $this->addRow('researches', [
            'name' => $name, 'age_id' => $age, 'parent_id' => $parent, 'branch_slot' => $slot,
            'building_level_id' => $reward, 'duration_seconds' => $seconds,
            'cost_item_id' => $this->id('items', ['age_id' => $age, 'name' => $material]),
            'cost_quantity' => $costs[$material],
        ]);
        unset($costs[$material]);
        foreach ($costs as $material => $quantity) {
            $this->insert('research_additional_costs', [
                'research_id' => $study, 'item_id' => $this->id('items', ['age_id' => $age, 'name' => $material]),
                'quantity' => $quantity,
            ]);
        }
        return $study;
    }

    private function moveShelterGoods(int $shelter, int $pit, int $base): void
    {
        // Collection locks inventory rows before writing stock. Use current, locking reads for both.
        $stores = $this->db->createCommand('SELECT i.id, p.map_id, p.player_id, p.x, p.y
            FROM player_inventories i JOIN player_buildings p ON p.id = i.player_building_id
            WHERE p.building_id = :shelter ORDER BY p.map_id, p.player_id, i.id FOR UPDATE',
            [':shelter' => $shelter])->queryAll();
        $village = null;
        $room = 0;
        foreach ($stores as $store) {
            $owner = [$store['map_id'], $store['player_id']];
            if ($owner !== $village) {
                $room = 0;
                $village = $owner;
            }
            $stacks = $this->db->createCommand('SELECT item_id, quantity FROM player_inventory_items
                WHERE player_inventory_id = :store ORDER BY item_id FOR UPDATE', [':store' => $store['id']])->queryAll();
            foreach ($stacks as $stack) {
                $remaining = (int)$stack['quantity'];
                while ($remaining > 0) {
                    if ($room === 0) {
                        $inventory = $this->placePit($store, $pit, $base);
                        $room = self::BASE_CAPACITY;
                    }
                    $amount = min($remaining, $room);
                    $this->db->createCommand()->upsert('player_inventory_items', [
                        'player_inventory_id' => $inventory, 'item_id' => $stack['item_id'], 'quantity' => $amount,
                    ], ['quantity' => new \yii\db\Expression('quantity + :amount', [':amount' => $amount])])->execute();
                    $room -= $amount;
                    $remaining -= $amount;
                }
            }
            // Its foreign key deletes the now-transferred stacks, including empty stacks.
            $this->delete('player_inventories', ['id' => $store['id']]);
        }
    }

    private function placePit(array $store, int $pit, int $base): int
    {
        // Same four buildable cells and map-wide overlap rule as ordinary placement.
        // Old databases also have a unique player/x/y index shared across maps.
        $site = $this->db->createCommand("WITH land AS (
                SELECT t.map_id, t.x, t.y FROM terrains t JOIN tiles tile ON tile.id = t.tile_id
                WHERE t.map_id = :map AND tile.type IN ('grass', 'dirt')
            )
            SELECT a.x, a.y FROM land a
            JOIN land b ON b.x = a.x + 1 AND b.y = a.y
            JOIN land c ON c.x = a.x AND c.y = a.y + 1
            JOIN land d ON d.x = a.x + 1 AND d.y = a.y + 1
            WHERE NOT EXISTS (SELECT 1 FROM player_buildings p JOIN buildings def ON def.id = p.building_id
                WHERE p.map_id = a.map_id AND p.x < a.x + 2 AND a.x < p.x + def.width
                    AND p.y < a.y + 2 AND a.y < p.y + def.length)
              AND NOT EXISTS (SELECT 1 FROM player_buildings p WHERE p.player_id = :player AND p.x = a.x AND p.y = a.y)
            ORDER BY ABS(a.x - :x) + ABS(a.y - :y), a.y, a.x LIMIT 1", [
                ':map' => $store['map_id'], ':player' => $store['player_id'], ':x' => $store['x'], ':y' => $store['y'],
            ])->queryOne();
        if (!$site) {
            throw new RuntimeException("No free 2x2 site for stored goods on map {$store['map_id']}. Free a site and retry.");
        }
        $owner = ['map_id' => $store['map_id'], 'player_id' => $store['player_id']];
        $placed = $this->addRow('player_buildings', $owner + $site + ['building_id' => $pit, 'building_level_id' => $base]);
        return $this->addRow('player_inventories', $owner + ['player_building_id' => $placed, 'capacity' => self::BASE_CAPACITY]);
    }

    public function down()
    {
        return false;
    }
}
