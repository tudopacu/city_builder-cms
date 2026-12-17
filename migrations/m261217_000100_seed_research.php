<?php

use yii\db\Migration;
use yii\db\Query;

/** Build a playable tree from this installation's catalog, in CMS age order. */
class m261217_000100_seed_research extends Migration
{
    // Default content for seeded ages that have no buildings or materials yet.
    private const WORKSHOPS = [
        'Lower Paleolithic' => ['Knapping shelter', 'Handaxe'],
        'Middle Paleolithic' => ['Hafting workshop', 'Hafted spear'],
        'Upper Paleolithic' => ['Carving shelter', 'Bone needle'],
        'Mesolithic' => ['Net maker', 'Fishing net'],
        'Neolithic' => ['Pottery kiln', 'Earthenware'],
        'Chalcolithic' => ['Copper furnace', 'Copper ingot'],
        'Bronze Age' => ['Bronze foundry', 'Bronze ingot'],
        'Iron Age' => ['Bloomery', 'Wrought iron'],
        'Classical Antiquity' => ['Glassworks', 'Glass vessel'],
        'Late Antiquity' => ['Mosaic workshop', 'Glass tesserae'],
        'Early Middle Ages' => ['Watermill', 'Milled grain'],
        'High Middle Ages' => ['Weaving hall', 'Broadcloth'],
        'Late Middle Ages' => ['Paper mill', 'Linen paper'],
        'Renaissance' => ['Print shop', 'Printed folio'],
        'Age of Exploration' => ['Navigation workshop', 'Marine compass'],
        'Scientific Revolution' => ['Optics workshop', 'Telescope lens'],
        'Enlightenment' => ['Instrument workshop', 'Precision scale'],
        'Industrial Age' => ['Machine works', 'Steam piston'],
        'Electrical Age' => ['Dynamo works', 'Armature coil'],
        'Atomic Age' => ['Electronics laboratory', 'Transistor'],
        'Space Age' => ['Satellite workshop', 'Orbital sensor'],
        'Information Age' => ['Chip foundry', 'Microprocessor'],
        'Biotechnology Age' => ['Bioprocess laboratory', 'Cultured enzyme'],
        'Artificial Intelligence Age' => ['Accelerator foundry', 'Inference chip'],
        'Intelligence Age' => ['Robotics laboratory', 'Adaptive actuator'],
        'Biological Engineering Age' => ['Tissue foundry', 'Tissue scaffold'],
        'Planetary Civilization Age' => ['Atmospheric works', 'Carbon sorbent'],
        'Interplanetary Age' => ['Orbital refinery', 'Asteroid alloy'],
        'Interstellar Civilization Age' => ['Stellar sailworks', 'Light sail'],
    ];

    private function addRow($table, array $values): int
    {
        $this->insert($table, $values);
        return (int)$this->db->getLastInsertID();
    }

    private function addBuilding($name, $category, $age, $capacity): int
    {
        $categoryId = (new Query())->from('building_categories')->select('id')->where(['name' => $category])->scalar();
        if (!$categoryId) {
            $categoryId = $this->addRow('building_categories', ['name' => $category]);
        }
        $id = $this->addRow('buildings', [
            'image_url' => $category === 'Storage' ? '/images/buildings/casa.png' : '/images/buildings/lean_to.png',
            'age_id' => $age, 'name' => $name, 'width' => 1, 'length' => 1, 'building_category_id' => $categoryId,
        ]);
        $this->addRow('building_levels', [
            'building_id' => $id, 'level' => 1, 'capacity' => $capacity, 'build_time_seconds' => 1,
        ]);
        return $id;
    }

    private function addMaterial($name, $age, $producer): int
    {
        $id = $this->addRow('items', ['age_id' => $age, 'name' => $name, 'type' => 'raw']);
        $this->addRow('building_productions', [
            'building_id' => $producer, 'item_id' => $id, 'quantity' => 5, 'production_time_seconds' => 15,
        ]);
        return $id;
    }

    public function safeUp()
    {
        $ages = (new Query())->from('ages')->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->all();
        $first = $ages[0]['id'];
        // A new village must be able to produce and store the first research payment.
        $free = (new Query())->from(['b' => 'buildings'])
            ->innerJoin(['l' => 'building_levels'], 'l.building_id = b.id AND l.level = 1')
            ->innerJoin(['c' => 'building_categories'], 'c.id = b.building_category_id')
            ->where(['b.age_id' => $first, 'l.population_cost' => 0])
            ->andWhere('NOT EXISTS (SELECT 1 FROM building_construction_costs k WHERE k.building_id = b.id)')
            ->orderBy('b.id, l.id');
        $supply = (clone $free)->innerJoin(['p' => 'building_productions'], 'p.building_id = b.id')
            ->innerJoin(['i' => 'items'], 'i.id = p.item_id')
            ->andWhere(['i.age_id' => $first])->andWhere(['<>', 'c.name', 'Storage'])
            ->andWhere(['between', 'p.quantity', 1, 50])
            ->select(['building' => 'b.id', 'item' => 'i.id'])->addOrderBy('p.id')->one();
        if ($supply) {
            $producer = $supply['building'];
            $currency = $supply['item'];
        } else {
            $producer = $this->addBuilding('Gathering camp', 'Production', $first, 0);
            $currency = $this->addMaterial('Reeds', $first, $producer);
        }
        $store = (clone $free)->andWhere(['c.name' => 'Storage'])->andWhere(['>=', 'l.capacity', 50])
            ->select('b.id')->scalar();
        if (!$store) {
            $store = $this->addBuilding('Village cache', 'Storage', $first, 50);
        }
        foreach ($ages as $index => $age) {
            $ageId = $age['id'];
            $targets = [];
            $items = (new Query())->from('items')->where(['age_id' => $ageId])->orderBy('id')->all();
            foreach ($items as $item) {
                if ($item['id'] != $currency) {
                    $targets[] = ['name' => 'Study ' . $item['name'], 'item_id' => $item['id']];
                }
            }
            $levels = (new Query())->from(['l' => 'building_levels'])
                ->innerJoin(['b' => 'buildings'], 'b.id = l.building_id')
                ->where(['b.age_id' => $ageId])->orderBy('l.level, b.id, l.id')
                ->select(['l.id', 'l.level', 'l.building_id', 'b.name'])->all();
            foreach ($levels as $level) {
                if ($index === 0 && $level['level'] == 1 && in_array($level['building_id'], [$producer, $store])) {
                    continue;
                }
                $targets[] = [
                    'name' => $level['level'] == 1 ? 'Design ' . $level['name'] : $level['name'] . ' · Level ' . $level['level'],
                    'building_level_id' => $level['id'],
                ];
            }
            // Supply the missing branches on fresh installations. Custom ages
            // without a workshop definition receive a storage expansion.
            if ($index === 0 && count($targets) < 3) {
                foreach (['Stone knapping' => 'Flint flakes', 'Cordage' => 'Braided cord'] as $study => $name) {
                    $targets[] = ['name' => $study, 'item_id' => $this->addMaterial($name, $first, $producer)];
                }
            }
            if (!$targets && isset(self::WORKSHOPS[$age['name']])) {
                [$workshop, $material] = self::WORKSHOPS[$age['name']];
                $buildingId = $this->addBuilding($workshop, 'Production', $ageId, 0);
                $levelId = (new Query())->from('building_levels')->where(['building_id' => $buildingId])->select('id')->scalar();
                $targets[] = ['name' => 'Design ' . $workshop, 'building_level_id' => $levelId];
                $targets[] = ['name' => 'Develop ' . $material, 'item_id' => $this->addMaterial($material, $ageId, $buildingId)];
            }
            if (!$targets || ($index === 0 && count($targets) < 3)) {
                $storeLevel = 1 + (int)(new Query())->from('building_levels')->where(['building_id' => $store])->max('level');
                $capacity = (int)(new Query())->from('building_levels')->where(['building_id' => $store])->max('capacity');
                $levelId = $this->addRow('building_levels', [
                    'building_id' => $store, 'level' => $storeLevel, 'capacity' => $capacity + 50,
                    'build_time_seconds' => 1,
                ]);
                $targets[] = ['name' => 'Expand village storage · ' . $storeLevel, 'building_level_id' => $levelId];
            }

            $balance = ['age_id' => $ageId, 'cost_item_id' => $currency,
                'cost_quantity' => min(30, 2 + $index), 'duration_seconds' => 30 * ($index + 1)];
            $nodes = [];
            foreach ($targets as $position => $target) {
                $target['name'] = mb_substr($target['name'], 0, 255);
                $nodes[] = $this->addRow('researches', $target + $balance + [
                    'parent_id' => $position ? $nodes[intdiv($position - 1, 3)] : null,
                    'branch_slot' => $position ? (($position - 1) % 3) + 1 : 1,
                ]);
            }
            if (isset($ages[$index + 1])) {
                $this->addRow('researches', [
                    'name' => mb_substr('Enter ' . $ages[$index + 1]['name'], 0, 255),
                    'duration_seconds' => 2 * $balance['duration_seconds'],
                    'cost_quantity' => 2 * $balance['cost_quantity'],
                ] + $balance);
            }
        }
        // Preserve the progression of players who already reached a later age.
        $this->execute('INSERT INTO player_researches (player_id, research_id, started_at, finishes_at, completed_at)
            SELECT p.id, r.id, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), UNIX_TIMESTAMP()
            FROM players p JOIN ages a ON a.id = p.age_id
            JOIN ages earlier ON (earlier.sort_order, earlier.id) < (a.sort_order, a.id)
            JOIN researches r ON r.age_id = earlier.id');
    }

    public function safeDown()
    {
        // Generated content can already be in use by buildings, inventories and player history.
        return false;
    }
}
