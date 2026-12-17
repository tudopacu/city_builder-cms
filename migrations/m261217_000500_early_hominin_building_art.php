<?php

use yii\db\Migration;
use yii\db\Query;

class m261217_000500_early_hominin_building_art extends Migration
{
    private const ART = [
        'Brush Windbreak' => ['brush_windbreak', 'oval_brush_hut'],
        'Foraging Camp' => ['foraging_camp', 'riverbed_platform'],
        'Open Campfire' => ['open_campfire', 'stone_ringed_hearth'],
        'Knapping Circle' => ['knapping_circle', 'handaxe_workshop'],
        'Butchery Station' => ['butchery_station', 'drying_rack_tanning_pit'],
        'Ochre Grinding Stone' => ['ochre_grinding_stone', 'ritual_painting_shelter'],
    ];

    public function up()
    {
        $this->db->transaction(function () {
            // Placement takes this same lock before validating terrain and overlap.
            $this->db->createCommand('SELECT id FROM maps ORDER BY id FOR UPDATE')->queryColumn();
            $age = (new Query())->select('id')->from('ages')->where(['name' => 'Early Hominin Age'])->scalar($this->db);
            $expanded = [];
            foreach (self::ART as $name => $sprites) {
                $building = (new Query())->from('buildings')->where(['name' => $name, 'age_id' => $age])->one($this->db);
                if (!$building) {
                    throw new RuntimeException("Missing first-age building: $name");
                }
                $id = (int)$building['id'];
                if ($building['width'] < 2 || $building['length'] < 2) {
                    $expanded[] = $id;
                }
                $this->update('buildings', [
                    'image_url' => $this->imagePath($sprites[0]),
                    'width' => max(2, (int)$building['width']),
                    'length' => max(2, (int)$building['length']),
                ], ['id' => $id]);
                foreach ($sprites as $index => $sprite) {
                    $this->update('building_levels', ['image_url' => $this->imagePath($sprite)],
                        ['building_id' => $id, 'level' => $index + 1]);
                }
            }
            if ($expanded) {
                $this->checkExpandedPlacements($expanded);
            }
        });
        if (getenv('REDIS_HOST')) {
            $config = require __DIR__ . '/../config/redis.php';
            $redis = Yii::createObject($config + ['connectionTimeout' => 2, 'dataTimeout' => 2]);
            $redis->executeCommand('DEL', ['v2:buildings:all', 'v3:buildings:all']);
            $redis->close();
        }
    }

    private function imagePath(string $sprite): string
    {
        return '/images/buildings/early_hominin/' . $sprite . '.png';
    }

    private function checkExpandedPlacements(array $buildingIds): void
    {
        $invalid = (new Query())->select(['p.id', 'p.map_id', 'p.x', 'p.y'])
            ->from(['p' => 'player_buildings'])->innerJoin(['b' => 'buildings'], 'b.id = p.building_id')
            ->where(['p.building_id' => $buildingIds])
            ->andWhere("(
                SELECT COUNT(*) FROM terrains t JOIN tiles tile ON tile.id = t.tile_id
                WHERE t.map_id = p.map_id AND t.x >= p.x AND t.x < p.x + b.width
                  AND t.y >= p.y AND t.y < p.y + b.length AND tile.type IN ('grass', 'dirt')
            ) <> b.width * b.length OR EXISTS (
                SELECT 1 FROM player_buildings q JOIN buildings other ON other.id = q.building_id
                WHERE q.map_id = p.map_id AND q.id <> p.id
                  AND q.x < p.x + b.width AND p.x < q.x + other.width
                  AND q.y < p.y + b.length AND p.y < q.y + other.length
            )")->one($this->db);
        if ($invalid) {
            throw new RuntimeException("Building {$invalid['id']} on map {$invalid['map_id']} at ({$invalid['x']}, {$invalid['y']}) needs clear land for its larger footprint.");
        }
    }

    public function down()
    {
        return false; // The previous sizes and custom artwork cannot be reconstructed.
    }
}
