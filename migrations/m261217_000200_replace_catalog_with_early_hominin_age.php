<?php

use yii\db\Migration;
use yii\db\Query;

/** Replace the game catalog and restart the player economy with the first age. */
class m261217_000200_replace_catalog_with_early_hominin_age extends Migration
{
    // Foreign-key order. Player research and intersections are handled separately.
    private const PLAYER_TABLES = [
        'player_inventory_items', 'player_inventories', 'player_building_productions', 'player_buildings',
    ];
    private const CATALOG_TABLES = [
        'building_workers', 'building_construction_costs', 'building_productions',
        'item_recipe_inputs', 'item_recipes', 'building_levels', 'buildings', 'items',
    ];

    private const RESOURCES = [
        'Branches' => ['raw', 'Wood from bushes and fallen trees for shelters, tools and firewood.'],
        'Cobbles' => ['raw', 'Riverbed and outcrop stones for construction and knapping.'],
        'Wild Berries' => ['raw', 'Fast-spoiling, low-nutrition food gathered from forage patches.'],
        'Carcass' => ['raw', 'A whole animal recovered from hunting or scavenging grounds.'],
        'Raw Meat' => ['raw', 'Meat cut from a carcass for cooking or drying.'],
        'Raw Hides' => ['raw', 'Untreated skins from the butchery station.'],
        'Bone & Antler' => ['raw', 'Butchery byproducts used to brace shelters.'],
        'Red Ochre' => ['raw', 'Iron-rich clay gathered for pigment.'],
        'Sharp Flakes' => ['compound', 'Knapped cutting tools. Design effect: 25% faster gathering.'],
        'Handaxes' => ['compound', 'Shaped stone tools. Design effect: 50% faster construction and butchery.'],
        'Cooked Meat' => ['compound', 'Fire-cooked food with double the calories and half the spoilage of raw meat.'],
        'Dried Meat' => ['compound', 'Preserved meat for travel and winter.'],
        'Cured Hides' => ['compound', 'Treated hides for shelter insulation.'],
        'Ochre Pigment' => ['compound', 'Ground ochre for cultural work and ritual painting.'],
        'Knowledge' => ['raw', 'Experience shared by the band and spent on research.'],
    ];

    // Each line evolves in place. The numeric values are housing and storage capacity.
    private const LINES = [
        [
            ['Brush Windbreak', 3, 200, 'A sleeping nest of branches anchored with river stones that provides low warmth.'],
            ['Oval Brush Hut', 6, 300, 'A weatherproof oval shelter braced with bone and covered in cured hides for high warmth and 10% faster rest recovery.'],
        ], [
            ['Foraging Camp', 0, 0, 'A gathering site for berries, branches and river stones.'],
            ['Riverbed Platform', 0, 0, 'A raised deck for gathering berries and cobbles without the mud movement penalty.'],
        ], [
            ['Open Campfire', 0, 0, 'A communal fire for cooking and protection from predators with a 15% morale aura.'],
            ['Stone-Ringed Hearth', 0, 0, 'A sheltered stone hearth that uses less fuel, yields more cooked meat and has a 30% morale aura.'],
        ], [
            ['Knapping Circle', 0, 0, 'An open clearing for striking sharp flakes from river cobbles.'],
            ['Handaxe Workshop', 0, 0, 'Anvils and bracing logs for shaping symmetrical handaxes.'],
        ], [
            ['Butchery Station', 0, 0, 'A carcass-processing site for meat, hides, bone and antler.'],
            ['Drying Rack & Tanning Pit', 0, 0, 'Wooden frames for stretching hides and preserving meat.'],
        ], [
            ['Ochre Grinding Stone', 0, 0, 'A stone slab for grinding red clay into pigment.'],
            ['Ritual Painting Shelter', 0, 0, 'A decorated overhang for preparing pigment and sharing symbolic designs with a 20% morale aura.'],
        ],
    ];

    private const LEVEL_COSTS = [
        'Brush Windbreak' => ['Branches' => 4, 'Cobbles' => 2],
        'Oval Brush Hut' => ['Branches' => 8, 'Cobbles' => 4, 'Cured Hides' => 2, 'Bone & Antler' => 1],
        'Foraging Camp' => ['Branches' => 3],
        'Riverbed Platform' => ['Branches' => 10, 'Cobbles' => 4, 'Handaxes' => 2],
        'Open Campfire' => ['Branches' => 6],
        'Stone-Ringed Hearth' => ['Branches' => 8, 'Cobbles' => 10],
        'Knapping Circle' => ['Branches' => 2, 'Cobbles' => 4],
        'Handaxe Workshop' => ['Branches' => 6, 'Cobbles' => 8, 'Sharp Flakes' => 2],
        'Butchery Station' => ['Branches' => 4, 'Sharp Flakes' => 2],
        'Drying Rack & Tanning Pit' => ['Branches' => 8, 'Handaxes' => 2],
        'Ochre Grinding Stone' => ['Cobbles' => 6, 'Branches' => 2],
        'Ritual Painting Shelter' => ['Branches' => 10, 'Cobbles' => 6, 'Cured Hides' => 2],
    ];

    // Output per minute and recipe inputs. The building-specific tables in the
    // design give hearth fuel and drying yields where the resource summary differs.
    private const OUTPUTS = [
        'Foraging Camp' => [
            'Branches' => [3, []], 'Cobbles' => [2, []], 'Wild Berries' => [3, []],
            'Carcass' => [1, []], 'Red Ochre' => [1, []], 'Knowledge' => [3, []],
        ],
        'Riverbed Platform' => [
            'Branches' => [3, []], 'Cobbles' => [3, []], 'Wild Berries' => [5, []],
            'Carcass' => [1, []], 'Red Ochre' => [1, []], 'Knowledge' => [3, []],
        ],
        'Open Campfire' => ['Cooked Meat' => [2, ['Branches' => 2, 'Raw Meat' => 2]]],
        'Stone-Ringed Hearth' => ['Cooked Meat' => [3, ['Branches' => 1, 'Raw Meat' => 2]]],
        'Knapping Circle' => ['Sharp Flakes' => [1, ['Cobbles' => 2]]],
        'Handaxe Workshop' => [
            'Sharp Flakes' => [1, ['Cobbles' => 2]], 'Handaxes' => [1, ['Cobbles' => 2, 'Branches' => 1]],
        ],
        'Butchery Station' => [
            'Raw Meat' => [2, ['Carcass' => 1]], 'Raw Hides' => [1, ['Carcass' => 1]],
            'Bone & Antler' => [1, ['Carcass' => 1]],
        ],
        'Drying Rack & Tanning Pit' => [
            'Raw Meat' => [2, ['Carcass' => 1]], 'Raw Hides' => [1, ['Carcass' => 1]],
            'Bone & Antler' => [1, ['Carcass' => 1]], 'Dried Meat' => [2, ['Raw Meat' => 2]],
            'Cured Hides' => [1, ['Raw Hides' => 1, 'Branches' => 1]],
        ],
        'Ochre Grinding Stone' => ['Ochre Pigment' => [1, ['Red Ochre' => 2, 'Cobbles' => 1]], 'Knowledge' => [5, []]],
        'Ritual Painting Shelter' => ['Ochre Pigment' => [2, ['Red Ochre' => 2, 'Cobbles' => 1]], 'Knowledge' => [12, []]],
    ];

    // name, parent, branch slot, Knowledge, reward. Prices for split rewards
    // add up to the published technology price. The final has no item or level.
    private const RESEARCH = [
        ['Stone Flaking', null, 1, 10, 'Knapping Circle'],
        ['Flake Knapping', 'Stone Flaking', 1, 5, 'Sharp Flakes'],
        ['Fire Control', 'Stone Flaking', 2, 14, 'Open Campfire'],
        ['Hearth Cooking', 'Fire Control', 1, 6, 'Cooked Meat'],
        ['Stone Architecture', 'Fire Control', 2, 40, 'Stone-Ringed Hearth'],
        ['Scavenging Tactics', 'Flake Knapping', 1, 9, 'Butchery Station'],
        ['Carcass Tracking', 'Scavenging Tactics', 1, 6, 'Carcass'],
        ['Meat Dressing', 'Carcass Tracking', 1, 8, 'Raw Meat'],
        ['Hide Removal', 'Meat Dressing', 1, 6, 'Raw Hides'],
        ['Bone Recovery', 'Meat Dressing', 2, 6, 'Bone & Antler'],
        ['Symmetrical Tools', 'Bone Recovery', 1, 40, 'Handaxe Workshop'],
        ['Bifacial Knapping', 'Symmetrical Tools', 1, 20, 'Handaxes'],
        ['Woodworking', 'Bifacial Knapping', 1, 90, 'Riverbed Platform'],
        ['Hide-Working', 'Hide Removal', 1, 20, 'Drying Rack & Tanning Pit'],
        ['Hide Curing', 'Hide-Working', 1, 15, 'Cured Hides'],
        ['Meat Drying', 'Hide-Working', 2, 15, 'Dried Meat'],
        ['Insulated Shelters', 'Hide Curing', 1, 15, 'Oval Brush Hut'],
        ['Pigment Discovery', 'Insulated Shelters', 1, 32, 'Ochre Grinding Stone'],
        ['Ochre Prospecting', 'Pigment Discovery', 1, 31, 'Red Ochre'],
        ['Pigment Grinding', 'Ochre Prospecting', 1, 32, 'Ochre Pigment'],
        ['Ritual Painting', 'Pigment Grinding', 1, 50, 'Ritual Painting Shelter'],
        ['Symbolic Thought', null, null, 100, null],
    ];

    private $ids = [];

    public function up()
    {
        $age = (new Query())->from('ages')->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->one($this->db);
        if (!$age || $age['name'] !== 'Early Hominin Age') {
            throw new RuntimeException('The first configured age must be Early Hominin Age.');
        }

        $this->prepareLevelSchema();
        $this->db->transaction(function () use ($age) {
            // Both new level tables start empty and are populated by this transaction.
            // If resetting an AUTO_INCREMENT fails afterward, a retry only repairs
            // the sequences and preserves progress accumulated since the commit.
            if ((new Query())->from('building_level_costs')->exists($this->db)) {
                return;
            }
            $this->ids = [];
            $this->clearCatalogAndProgress((int)$age['id']);
            $items = [];
            foreach (self::RESOURCES as $name => [$type, $description]) {
                $items[$name] = $this->addRow('items', [
                    'age_id' => $age['id'], 'name' => $name, 'type' => $type, 'description' => $description,
                    'is_tradeable' => $name !== 'Knowledge',
                    'icon_url' => $name === 'Branches' ? '/images/items/stick.png' : null,
                ]);
            }
            $levels = $this->seedBuildings((int)$age['id'], $items);
            $research = [];
            foreach (self::RESEARCH as [$name, $parent, $slot, $cost, $target]) {
                $research[$name] = $this->addRow('researches', [
                    'name' => $name, 'age_id' => $age['id'], 'parent_id' => $parent ? $research[$parent] : null,
                    'branch_slot' => $slot, 'cost_item_id' => $items['Knowledge'], 'cost_quantity' => $cost,
                    'duration_seconds' => 2 * $cost, 'building_level_id' => $target === null ? null : ($levels[$target] ?? null),
                    'item_id' => $target === null ? null : ($items[$target] ?? null),
                ]);
            }
        });

        // InnoDB ALTER implicitly commits. Seed explicit IDs in one transaction
        // first, then align each affected sequence with its new maximum.
        $tables = array_merge(self::PLAYER_TABLES, self::CATALOG_TABLES, ['researches']);
        foreach (['roads', 'intersections'] as $table) {
            if (!(new Query())->from($table)->exists($this->db)) {
                $tables[] = $table;
            }
        }
        foreach ($tables as $table) {
            $this->execute("ALTER TABLE {{%$table}} AUTO_INCREMENT = 1");
        }

        // The API caches ID-bearing catalogs. Drop only the game catalog keys
        // in the configured Redis database before the reset finishes.
        if (getenv('REDIS_HOST')) {
            $config = require __DIR__ . '/../config/redis.php';
            $redis = Yii::createObject($config + ['connectionTimeout' => 2, 'dataTimeout' => 2]);
            $redis->executeCommand('DEL', ['v2:buildings:all', 'v2:items:all']);
            $redis->close();
        }
    }

    private function prepareLevelSchema(): void
    {
        if (!$this->db->getTableSchema('building_levels', true)->getColumn('name')) {
            $this->addColumn('building_levels', 'name', $this->string());
        }
        if (!$this->db->getTableSchema('building_level_costs', true)) {
            $this->createTable('building_level_costs', [
                'building_level_id' => $this->integer()->notNull(),
                'item_id' => $this->integer()->notNull(),
                'quantity' => $this->integer()->notNull(),
                'PRIMARY KEY (building_level_id, item_id)',
                'FOREIGN KEY (building_level_id) REFERENCES building_levels (id) ON DELETE CASCADE',
                'FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE',
            ]);
        }
        if (!$this->db->getTableSchema('building_level_outputs', true)) {
            $this->createTable('building_level_outputs', [
                'building_level_id' => $this->integer()->notNull(),
                'building_production_id' => $this->integer()->notNull(),
                'recipe_id' => $this->integer(),
                'quantity' => $this->integer()->notNull(),
                'PRIMARY KEY (building_level_id, building_production_id)',
                'FOREIGN KEY (building_level_id) REFERENCES building_levels (id) ON DELETE CASCADE',
                'FOREIGN KEY (building_production_id) REFERENCES building_productions (id) ON DELETE CASCADE',
                'FOREIGN KEY (recipe_id) REFERENCES item_recipes (id) ON DELETE CASCADE',
            ]);
        }
    }

    private function clearCatalogAndProgress(int $age): void
    {
        $this->delete('player_researches');
        foreach (self::PLAYER_TABLES as $table) {
            $this->delete($table);
        }
        // Roads referencing a player's intersections cascade. Map-owned intersections survive.
        $this->delete('intersections', ['not', ['player_id' => null]]);
        $this->update('players', ['age_id' => $age]);
        // MySQL checks self-referencing FKs per row. Remove leaves first.
        do {
            $removed = $this->db->createCommand('DELETE r FROM researches r
                LEFT JOIN researches child ON child.parent_id = r.id WHERE child.id IS NULL')->execute();
        } while ($removed > 0);
        if ((new Query())->from('researches')->exists($this->db)) {
            throw new RuntimeException('Cannot replace a cyclic research graph.');
        }
        foreach (self::CATALOG_TABLES as $table) {
            $this->delete($table);
        }
    }

    private function addRow(string $table, array $values): int
    {
        $id = ($this->ids[$table] ?? 0) + 1;
        $this->ids[$table] = $id;
        $this->insert($table, ['id' => $id] + $values);
        return $id;
    }

    private function categoryId(string $name): int
    {
        $id = (new Query())->from('building_categories')->select('id')->where(['name' => $name])
            ->orderBy('id')->scalar($this->db);
        if ($id === false) {
            $this->insert('building_categories', ['name' => $name]);
            $id = $this->db->getLastInsertID();
        }
        return (int)$id;
    }

    private function seedBuildings(int $age, array $items): array
    {
        $storage = $this->categoryId('Storage');
        $production = $this->categoryId('Production');
        $levels = [];
        foreach (self::LINES as $line) {
            $base = $line[0][0];
            $image = $base === 'Brush Windbreak' ? '/images/buildings/lean_to.png' : '/images/buildings/casa.png';
            $building = $this->addRow('buildings', [
                'name' => $base, 'description' => $line[0][3] . ' Upgrades to ' . $line[1][0] . '. ' . $line[1][3],
                'age_id' => $age, 'building_category_id' => $base === 'Brush Windbreak' ? $storage : $production,
                'image_url' => $image, 'width' => 1, 'length' => 1,
            ]);
            $productions = [];
            foreach ($line as $index => [$name, $housing, $capacity]) {
                $level = $this->addRow('building_levels', [
                    'building_id' => $building, 'name' => $name, 'level' => $index + 1, 'build_time_seconds' => 30 * ($index + 1),
                    'capacity' => $capacity, 'population_capacity' => $housing, 'population_cost' => 0, 'image_url' => $image,
                ]);
                $levels[$name] = $level;
                foreach (self::LEVEL_COSTS[$name] as $resource => $quantity) {
                    $cost = ['item_id' => $items[$resource], 'quantity' => $quantity];
                    $this->insert('building_level_costs', ['building_level_id' => $level] + $cost);
                    // New accounts have no terrain gathering or inventory outside a storage building.
                    // The two starter placements bootstrap production and storage.
                    if ($index === 0 && !in_array($name, ['Brush Windbreak', 'Foraging Camp'], true)) {
                        $this->addRow('building_construction_costs', ['building_id' => $building] + $cost);
                    }
                }
                foreach (self::OUTPUTS[$name] ?? [] as $output => [$quantity, $inputs]) {
                    if (!isset($productions[$output])) {
                        $productions[$output] = $this->addRow('building_productions', [
                            'building_id' => $building, 'item_id' => $items[$output], 'quantity' => $quantity,
                            'production_time_seconds' => 60,
                        ]);
                    }
                    $recipe = null;
                    if ($inputs) {
                        $recipe = $this->addRow('item_recipes', ['item_id' => $items[$output], 'production_time_seconds' => 60]);
                        foreach ($inputs as $input => $amount) {
                            $this->addRow('item_recipe_inputs', ['recipe_id' => $recipe, 'input_item_id' => $items[$input], 'quantity' => $amount]);
                        }
                    }
                    $this->insert('building_level_outputs', [
                        'building_level_id' => $level, 'building_production_id' => $productions[$output],
                        'recipe_id' => $recipe, 'quantity' => $quantity,
                    ]);
                }
            }
        }
        return $levels;
    }

    public function down()
    {
        return false; // Previous player progress and catalog IDs cannot be reconstructed.
    }
}
