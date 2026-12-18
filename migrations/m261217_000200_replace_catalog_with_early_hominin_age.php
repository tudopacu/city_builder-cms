<?php

use yii\db\Migration;
use yii\db\Query;

/** Seed the final first-age catalog on a fresh installation. */
class m261217_000200_replace_catalog_with_early_hominin_age extends Migration
{
    private const ITEM_ART = '/images/items/early_hominin/';
    private const BUILDING_ART = '/images/buildings/early_hominin/';

    private const RESOURCES = [
        'Branches' => ['raw', 'branches', 'Wood from bushes and fallen trees for shelters, tools and firewood.'],
        'Cobbles' => ['raw', 'cobbles', 'Riverbed and outcrop stones for construction and knapping.'],
        'Wild Berries' => ['raw', 'wild_berries', 'Fast-spoiling, low-nutrition food gathered from forage patches.'],
        'Carcass' => ['raw', 'carcass', 'A whole animal recovered from hunting or scavenging grounds.'],
        'Raw Meat' => ['raw', 'raw_meat', 'Meat cut from a carcass for cooking or drying.'],
        'Raw Hides' => ['raw', 'raw_hides', 'Untreated skins from the butchery station.'],
        'Bone & Antler' => ['raw', 'bone_and_antler', 'Butchery byproducts used to brace shelters.'],
        'Red Ochre' => ['raw', 'red_ochre', 'Iron-rich clay gathered for pigment.'],
        'Sharp Flakes' => ['compound', 'sharp_flakes', 'Knapped cutting tools. Design effect: 25% faster gathering.'],
        'Handaxes' => ['compound', 'handaxes', 'Shaped stone tools. Design effect: 50% faster construction and butchery.'],
        'Cooked Meat' => ['compound', 'cooked_meat', 'Fire-cooked food with double the calories and half the spoilage of raw meat.'],
        'Dried Meat' => ['compound', 'dried_meat', 'Preserved meat for travel and winter.'],
        'Cured Hides' => ['compound', 'cured_hides', 'Treated hides for shelter insulation.'],
        'Ochre Pigment' => ['compound', 'ochre_pigment', 'Ground ochre for cultural work and ritual painting.'],
    ];

    // Each level specifies its name, sprite, housing and storage capacity.
    private const BUILDINGS = [
        'Brush Windbreak' => [
            'category' => 'Housing',
            'description' => 'A sleeping nest of branches anchored with river stones that provides low warmth.'
                . ' Upgrades to Oval Brush Hut. A weatherproof oval shelter braced with bone and covered in cured hides for high warmth and 10% faster rest recovery.',
            'levels' => [
                ['Brush Windbreak', 'brush_windbreak', 3, 0],
                ['Oval Brush Hut', 'oval_brush_hut', 6, 0],
            ],
        ],
        'Foraging Camp' => [
            'category' => 'Production',
            'description' => 'A gathering site for berries, branches and river stones.'
                . ' Upgrades to Riverbed Platform. A raised deck for gathering berries and cobbles without the mud movement penalty.',
            'levels' => [
                ['Foraging Camp', 'foraging_camp', 0, 0],
                ['Riverbed Platform', 'riverbed_platform', 0, 0],
            ],
        ],
        'Open Campfire' => [
            'category' => 'Production',
            'description' => 'A communal fire for cooking and protection from predators with a 15% morale aura.'
                . ' Upgrades to Stone-Ringed Hearth. A sheltered stone hearth that uses less fuel, yields more cooked meat and has a 30% morale aura.',
            'levels' => [
                ['Open Campfire', 'open_campfire', 0, 0],
                ['Stone-Ringed Hearth', 'stone_ringed_hearth', 0, 0],
            ],
        ],
        'Knapping Circle' => [
            'category' => 'Production',
            'description' => 'An open clearing for striking sharp flakes from river cobbles.'
                . ' Upgrades to Handaxe Workshop. Anvils and bracing logs for shaping symmetrical handaxes.',
            'levels' => [
                ['Knapping Circle', 'knapping_circle', 0, 0],
                ['Handaxe Workshop', 'handaxe_workshop', 0, 0],
            ],
        ],
        'Butchery Station' => [
            'category' => 'Production',
            'description' => 'A carcass-processing site for meat, hides, bone and antler.'
                . ' Upgrades to Drying Rack & Tanning Pit. Wooden frames for stretching hides and preserving meat.',
            'levels' => [
                ['Butchery Station', 'butchery_station', 0, 0],
                ['Drying Rack & Tanning Pit', 'drying_rack_tanning_pit', 0, 0],
            ],
        ],
        'Ochre Grinding Stone' => [
            'category' => 'Production',
            'description' => 'A stone slab for grinding red clay into pigment.'
                . ' Upgrades to Ritual Painting Shelter. A decorated overhang for preparing pigment and sharing symbolic designs with a 20% morale aura.',
            'levels' => [
                ['Ochre Grinding Stone', 'ochre_grinding_stone', 0, 0],
                ['Ritual Painting Shelter', 'ritual_painting_shelter', 0, 0],
            ],
        ],
        'Storage Pit' => [
            'category' => 'Storage',
            'description' => 'An earthen cache for gathered goods. Lining and covering the pit increase its capacity.',
            'levels' => [
                ['Storage Pit', 'storage_pit', 0, 20],
                ['Lined Storage Pit', 'lined_storage_pit', 0, 30],
                ['Covered Storage Pit', 'covered_storage_pit', 0, 40],
            ],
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
        'Lined Storage Pit' => ['Cobbles' => 6, 'Sharp Flakes' => 2],
        'Covered Storage Pit' => ['Branches' => 8, 'Sharp Flakes' => 3],
    ];

    // Production IDs are shared across levels of a building. Each level sets its yield and inputs.
    private const OUTPUTS = [
        'Foraging Camp' => [
            1 => ['Branches', 3, []],
            2 => ['Cobbles', 2, []],
            3 => ['Wild Berries', 3, []],
            4 => ['Carcass', 1, []],
            5 => ['Red Ochre', 1, []],
        ],
        'Riverbed Platform' => [
            1 => ['Branches', 3, []],
            2 => ['Cobbles', 3, []],
            3 => ['Wild Berries', 5, []],
            4 => ['Carcass', 1, []],
            5 => ['Red Ochre', 1, []],
        ],
        'Open Campfire' => [
            7 => ['Cooked Meat', 2, ['Branches' => 2, 'Raw Meat' => 2]],
        ],
        'Stone-Ringed Hearth' => [
            7 => ['Cooked Meat', 3, ['Branches' => 1, 'Raw Meat' => 2]],
        ],
        'Knapping Circle' => [
            8 => ['Sharp Flakes', 1, ['Cobbles' => 2]],
        ],
        'Handaxe Workshop' => [
            8 => ['Sharp Flakes', 1, ['Cobbles' => 2]],
            9 => ['Handaxes', 1, ['Cobbles' => 2, 'Branches' => 1]],
        ],
        'Butchery Station' => [
            10 => ['Raw Meat', 2, ['Carcass' => 1]],
            11 => ['Raw Hides', 1, ['Carcass' => 1]],
            12 => ['Bone & Antler', 1, ['Carcass' => 1]],
        ],
        'Drying Rack & Tanning Pit' => [
            10 => ['Raw Meat', 2, ['Carcass' => 1]],
            11 => ['Raw Hides', 1, ['Carcass' => 1]],
            12 => ['Bone & Antler', 1, ['Carcass' => 1]],
            13 => ['Dried Meat', 2, ['Raw Meat' => 2]],
            14 => ['Cured Hides', 1, ['Raw Hides' => 1, 'Branches' => 1]],
        ],
        'Ochre Grinding Stone' => [
            15 => ['Ochre Pigment', 1, ['Red Ochre' => 2, 'Cobbles' => 1]],
        ],
        'Ritual Painting Shelter' => [
            15 => ['Ochre Pigment', 2, ['Red Ochre' => 2, 'Cobbles' => 1]],
        ],
    ];

    // Name, parent, branch slot, duration in seconds, reward and material prices (primary cost first).
    private const RESEARCH = [
        ['Stone Flaking', null, 1, 20, 'Knapping Circle', ['Cobbles' => 6, 'Branches' => 2]],
        ['Flake Knapping', 'Stone Flaking', 1, 10, 'Sharp Flakes', ['Cobbles' => 5, 'Branches' => 2]],
        ['Fire Control', 'Stone Flaking', 2, 28, 'Open Campfire', ['Branches' => 7, 'Cobbles' => 2]],
        ['Hearth Cooking', 'Fire Control', 1, 12, 'Cooked Meat', ['Wild Berries' => 8, 'Branches' => 4]],
        ['Stone Architecture', 'Fire Control', 2, 80, 'Stone-Ringed Hearth', ['Cobbles' => 15, 'Branches' => 4]],
        ['Scavenging Tactics', 'Flake Knapping', 1, 18, 'Butchery Station', ['Sharp Flakes' => 4, 'Wild Berries' => 5]],
        ['Carcass Tracking', 'Scavenging Tactics', 1, 12, 'Carcass', ['Wild Berries' => 7, 'Sharp Flakes' => 3]],
        ['Meat Dressing', 'Carcass Tracking', 1, 16, 'Raw Meat', ['Carcass' => 8, 'Sharp Flakes' => 4]],
        ['Hide Removal', 'Meat Dressing', 1, 12, 'Raw Hides', ['Carcass' => 10, 'Sharp Flakes' => 5]],
        ['Bone Recovery', 'Meat Dressing', 2, 12, 'Bone & Antler', ['Carcass' => 12, 'Sharp Flakes' => 4]],
        ['Symmetrical Tools', 'Bone Recovery', 1, 80, 'Handaxe Workshop', ['Bone & Antler' => 12, 'Cobbles' => 5, 'Sharp Flakes' => 3]],
        ['Bifacial Knapping', 'Symmetrical Tools', 1, 40, 'Handaxes', ['Bone & Antler' => 15, 'Cobbles' => 5, 'Sharp Flakes' => 5]],
        ['Woodworking', 'Bifacial Knapping', 1, 180, 'Riverbed Platform', ['Handaxes' => 30, 'Bone & Antler' => 14, 'Branches' => 9]],
        ['Hide-Working', 'Hide Removal', 1, 40, 'Drying Rack & Tanning Pit', ['Raw Hides' => 10, 'Carcass' => 11, 'Sharp Flakes' => 5]],
        ['Hide Curing', 'Hide-Working', 1, 30, 'Cured Hides', ['Raw Hides' => 14, 'Branches' => 5]],
        ['Meat Drying', 'Hide-Working', 2, 30, 'Dried Meat', ['Raw Meat' => 25, 'Branches' => 5]],
        ['Insulated Shelters', 'Hide Curing', 1, 30, 'Oval Brush Hut', ['Raw Hides' => 12, 'Branches' => 3, 'Sharp Flakes' => 5]],
        ['Pigment Discovery', 'Insulated Shelters', 1, 64, 'Ochre Grinding Stone', ['Cobbles' => 1, 'Wild Berries' => 9]],
        ['Ochre Prospecting', 'Pigment Discovery', 1, 62, 'Red Ochre', ['Wild Berries' => 12, 'Raw Meat' => 16, 'Sharp Flakes' => 3]],
        ['Pigment Grinding', 'Ochre Prospecting', 1, 64, 'Ochre Pigment', ['Red Ochre' => 26, 'Cobbles' => 2, 'Raw Hides' => 5]],
        ['Ritual Painting', 'Pigment Grinding', 1, 100, 'Ritual Painting Shelter', ['Ochre Pigment' => 26, 'Red Ochre' => 15]],
        ['Symbolic Thought', null, null, 200, null, ['Ochre Pigment' => 14, 'Cooked Meat' => 40, 'Dried Meat' => 40, 'Cured Hides' => 40, 'Handaxes' => 11]],
        ['Pit Lining', 'Flake Knapping', 2, 60, 'Lined Storage Pit', ['Cobbles' => 5, 'Sharp Flakes' => 2]],
        ['Cache Covering', 'Pit Lining', 1, 90, 'Covered Storage Pit', ['Branches' => 7, 'Sharp Flakes' => 3]],
    ];

    // Keep published catalog IDs stable even when MySQL has consumed IDs in a rolled-back seed.
    private $ids = [];

    public function safeUp()
    {
        $this->ids = [];
        $age = (new Query())->select('id')->from('{{%ages}}')->where(['name' => 'Early Hominin Age'])->scalar($this->db);
        if ($age === false) {
            throw new RuntimeException('The Early Hominin Age is missing.');
        }

        $items = [];
        foreach (self::RESOURCES as $name => [$type, $sprite, $description]) {
            $items[$name] = $this->addRow('{{%items}}', [
                'age_id' => $age,
                'name' => $name,
                'type' => $type,
                'description' => $description,
                'image_url' => self::ITEM_ART . $sprite . '.png',
            ]);
        }

        $levels = $this->seedBuildings((int) $age, $items);
        $studies = [];
        foreach (self::RESEARCH as [$name, $parent, $slot, $seconds, $reward, $costs]) {
            $primary = array_key_first($costs);
            $study = $this->addRow('{{%researches}}', [
                'name' => $name,
                'age_id' => $age,
                'parent_id' => $parent === null ? null : $studies[$parent],
                'branch_slot' => $slot,
                'duration_seconds' => $seconds,
                'building_level_id' => $reward === null ? null : ($levels[$reward] ?? null),
                'item_id' => $reward === null ? null : ($items[$reward] ?? null),
                'cost_item_id' => $items[$primary],
                'cost_quantity' => $costs[$primary],
            ]);
            $studies[$name] = $study;
            unset($costs[$primary]);
            foreach ($costs as $material => $quantity) {
                $this->insert('{{%research_additional_costs}}', [
                    'research_id' => $study, 'item_id' => $items[$material], 'quantity' => $quantity,
                ]);
            }
        }
    }

    private function addRow(string $table, array $values): int
    {
        $id = ($this->ids[$table] ?? 0) + 1;
        $this->ids[$table] = $id;
        $this->insert($table, ['id' => $id] + $values);
        return $id;
    }

    private function seedBuildings(int $age, array $items): array
    {
        $categories = [];
        foreach (['Production', 'Storage', 'Housing'] as $name) {
            $categories[$name] = $this->addRow('{{%building_categories}}', ['name' => $name]);
        }

        $levels = [];
        foreach (self::BUILDINGS as $name => $definition) {
            $building = $this->addRow('{{%buildings}}', [
                'name' => $name,
                'age_id' => $age,
                'building_category_id' => $categories[$definition['category']],
                'description' => $definition['description'],
                'width' => 2,
                'length' => 2,
                'image_url' => self::BUILDING_ART . $definition['levels'][0][1] . '.png',
            ]);
            $productions = [];
            foreach ($definition['levels'] as $index => [$levelName, $sprite, $housing, $capacity]) {
                $level = $this->addRow('{{%building_levels}}', [
                    'building_id' => $building,
                    'name' => $levelName,
                    'level' => $index + 1,
                    'build_time_seconds' => 30 * ($index + 1),
                    'capacity' => $capacity,
                    'population_capacity' => $housing,
                    'image_url' => self::BUILDING_ART . $sprite . '.png',
                ]);
                $levels[$levelName] = $level;
                foreach (self::LEVEL_COSTS[$levelName] ?? [] as $resource => $quantity) {
                    $cost = ['item_id' => $items[$resource], 'quantity' => $quantity];
                    $this->insert('{{%building_level_costs}}', ['building_level_id' => $level] + $cost);
                    // The shelter, gathering camp and storage pit can be placed with an empty inventory.
                    if ($index === 0 && !in_array($name, ['Brush Windbreak', 'Foraging Camp', 'Storage Pit'], true)) {
                        $this->addRow('{{%building_construction_costs}}', ['building_id' => $building] + $cost);
                    }
                }
                foreach (self::OUTPUTS[$levelName] ?? [] as $production => [$output, $quantity, $inputs]) {
                    if (!isset($productions[$production])) {
                        $this->insert('{{%building_productions}}', [
                            'id' => $production, 'building_id' => $building, 'item_id' => $items[$output],
                            'quantity' => $quantity, 'production_time_seconds' => 60,
                        ]);
                        $productions[$production] = true;
                    }
                    $recipe = null;
                    if ($inputs) {
                        $recipe = $this->addRow('{{%item_recipes}}', [
                            'item_id' => $items[$output], 'production_time_seconds' => 60,
                        ]);
                        foreach ($inputs as $input => $amount) {
                            $this->addRow('{{%item_recipe_inputs}}', [
                                'recipe_id' => $recipe, 'input_item_id' => $items[$input], 'quantity' => $amount,
                            ]);
                        }
                    }
                    $this->insert('{{%building_level_outputs}}', [
                        'building_level_id' => $level, 'building_production_id' => $production,
                        'recipe_id' => $recipe, 'quantity' => $quantity,
                    ]);
                }
            }
        }
        return $levels;
    }

    public function safeDown()
    {
        // Removing the catalog would cascade into player buildings, inventories and research.
        return false;
    }
}
