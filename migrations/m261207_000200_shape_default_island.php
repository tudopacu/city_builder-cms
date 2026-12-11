<?php

use yii\db\Migration;
use yii\db\Query;

class m261207_000200_shape_default_island extends Migration
{
    private const SHEET = '/images/maps/grass_and_water.png';

    // Bits identify the grassy corners of a diamond: back=1, right=2, front=4, left=8.
    // Both the grass/water and grass/dirt blocks use these same frame offsets.
    private const EDGE_FRAMES = [
        1 => 8, 2 => 9, 4 => 10, 8 => 11,
        3 => 16, 6 => 17, 12 => 18, 9 => 19,
        5 => 20, 10 => 21,
        11 => 4, 7 => 5, 14 => 6, 13 => 7,
    ];

    public function safeUp()
    {
        // The atlas seed assigned the starting location to the first map by ID.
        // Its display name and marker coordinates are editable in the CMS.
        $map = (new Query())->select(['id', 'width', 'length', 'image_url'])->from('{{%maps}}')
            ->orderBy(['id' => SORT_ASC])->limit(1)->one($this->db);
        if ($map === false) {
            throw new RuntimeException('Cannot shape the starting island because there are no maps.');
        }
        $mapId = $map['id'];
        if ((int) $map['width'] !== 50 || (int) $map['length'] !== 50) {
            throw new RuntimeException("Map #$mapId is {$map['width']}×{$map['length']}; the island requires a 50×50 grid.");
        }
        if ($map['image_url'] !== self::SHEET) {
            throw new RuntimeException("Map #$mapId requires the island tilesheet " . self::SHEET . '.');
        }
        $catalog = [];
        foreach ((new Query())->select(['id', 'set_x', 'set_y'])->from('{{%tiles}}')
            ->where(['sheet_url' => self::SHEET])->all($this->db) as $tile) {
            $catalog[4 * $tile['set_y'] + $tile['set_x']] = $tile['id'];
        }

        $cells = (new Query())->select(['id', 'x', 'y'])->from('{{%terrains}}')
            ->where(['map_id' => $mapId])->all($this->db);
        if (count($cells) !== 2500) {
            throw new RuntimeException("Expected a complete 50×50 terrain grid for map #$mapId.");
        }

        $occupied = [];
        $buildings = (new Query())->select(['p.x', 'p.y', 'b.width', 'b.length'])
            ->from(['p' => '{{%player_buildings}}'])->innerJoin(['b' => '{{%buildings}}'], 'p.building_id = b.id')
            ->where(['p.map_id' => $mapId])->all($this->db);
        foreach ($buildings as $building) {
            for ($x = $building['x']; $x < $building['x'] + $building['width']; $x++) {
                for ($y = $building['y']; $y < $building['y'] + $building['length']; $y++) {
                    $occupied[$x][$y] = true;
                }
            }
        }

        $groups = [];
        foreach ($cells as $cell) {
            $x = (int) $cell['x'];
            $y = (int) $cell['y'];
            if ($x < 0 || $x >= 50 || $y < 0 || $y >= 50) {
                throw new RuntimeException("Terrain at ($x, $y) is outside the seeded grid.");
            }
            $frame = $this->frameAt($x, $y);
            if (!isset($catalog[$frame])) {
                throw new RuntimeException("Missing island tile at spritesheet frame $frame.");
            }
            if (isset($occupied[$x][$y]) && !$this->isWalkable($frame)) {
                throw new RuntimeException("The new shoreline or water overlaps an existing building at ($x, $y).");
            }
            $groups[$frame][] = $cell['id'];
        }

        foreach ($groups as $frame => $ids) {
            $values = [
                'tile_id' => $catalog[$frame],
                'set_x' => $frame % 4,
                'set_y' => intdiv($frame, 4),
                'walkable' => $this->isWalkable($frame),
            ];
            if (!$values['walkable']) {
                $values['foliage_id'] = null;
            }
            $this->update('{{%terrains}}', $values, ['map_id' => $mapId, 'id' => $ids]);
        }
    }

    private function isWalkable(int $frame): bool
    {
        // Frames 4 through 23 are grass/water shoreline and open water.
        return $frame < 4 || $frame >= 24;
    }

    private function frameAt(int $x, int $y): int
    {
        $grass = 0;
        $hasDirt = false;
        foreach ([[$x, $y], [$x + 1, $y], [$x + 1, $y + 1], [$x, $y + 1]] as $corner => [$vx, $vy]) {
            $surface = $this->surfaceAt($vx, $vy);
            if ($surface === 'grass') {
                $grass |= 1 << $corner;
            }
            $hasDirt = $hasDirt || $surface === 'dirt';
        }
        $variant = crc32("$x,$y") & 3;
        if ($grass === 15) {
            return $variant;
        }
        if ($grass === 0) {
            return ($hasDirt ? 70 : 22) + ($variant % 2);
        }
        return ($hasDirt ? 48 : 0) + self::EDGE_FRAMES[$grass];
    }

    private function surfaceAt(int $x, int $y): string
    {
        // Use the isometric screen axes so left and right match the player's view.
        $across = $x - $y;
        $down = $x + $y - 50;
        $coast = ($across / 32) ** 2 + (($down - 2 * sin($across / 6)) / 28) ** 2;
        $lake = (($across - 14) / 7) ** 2 + (($down - 11 - sin($across / 3)) / 8) ** 2;
        if ($coast > 1 || $lake < 1) {
            return 'water';
        }
        $dirt = (($across + 15) / 9) ** 2 + (($down - 2 - 2 * sin($across / 5)) / 11) ** 2;
        return $dirt < 1 ? 'dirt' : 'grass';
    }

    public function safeDown()
    {
        echo "Restore a pre-migration backup to recover the previous terrain layout.\n";
        return false;
    }
}
