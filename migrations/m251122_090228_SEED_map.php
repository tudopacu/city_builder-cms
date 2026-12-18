<?php

use yii\db\Migration;

class m251122_090228_SEED_map extends Migration
{
    private const SHEET = '/images/maps/grass_and_water.png';

    // Published tile ID, type, sheet column, sheet row and frame description.
    private const TILES = [
        [1, 'grass', 0, 0, 'Dense grass with a pale front edge'],
        [5, 'grass', 1, 0, 'Tall grass with a bright patch on the right'],
        [6, 'grass', 2, 0, 'Uneven grass with a bright central tuft'],
        [7, 'grass', 3, 0, 'Dense grass with tall blades at the back'],
        [8, 'shore', 0, 1, 'Grassy bank with water at the front tip'],
        [9, 'shore', 1, 1, 'Grassy bank with water at the left tip'],
        [10, 'shore', 2, 1, 'Grass with a notch and tall blades at the back'],
        [11, 'shore', 3, 1, 'Grassy bank with water at the right tip'],
        [12, 'shore', 0, 2, 'Water with a grassy islet at the back'],
        [13, 'shore', 1, 2, 'Open water with a grassy point on the right'],
        [14, 'shore', 2, 2, 'Open water with a small grass tuft at the front'],
        [15, 'shore', 3, 2, 'Open water with a grassy point on the left'],
        [16, 'shore', 0, 3, 'Grassy bank with an indented front-left shoreline'],
        [17, 'shore', 1, 3, 'Grass with an indented back-left shoreline'],
        [18, 'shore', 2, 3, 'Grass with an indented back-right shoreline'],
        [19, 'shore', 3, 3, 'Grassy bank with an indented front-right shoreline'],
        [20, 'shore', 0, 4, 'Straight grassy bank with water along the front-left edge'],
        [21, 'shore', 1, 4, 'Straight grassy bank with water along the back-left edge'],
        [22, 'shore', 2, 4, 'Straight grassy bank with water along the back-right edge'],
        [23, 'shore', 3, 4, 'Straight grassy bank with water along the front-right edge'],
        [24, 'shore', 0, 5, 'Grass at the front and back with water on both sides'],
        [25, 'shore', 1, 5, 'Water channel between grass on the left and right'],
        [2, 'water', 2, 5, 'Open water with a broad band of ripples'],
        [26, 'water', 3, 5, 'Open water with scattered short ripples'],
        [3, 'dirt', 0, 6, 'Bare dirt with a cluster of pale pebbles'],
        [27, 'dirt', 1, 6, 'Bare dirt with a dark patch left of center'],
        [28, 'dirt', 2, 6, 'Bare dirt with a darker patch at the back'],
        [4, 'road', 3, 6, 'Bare dirt with a pale pebble near the back'],
        [29, 'shore', 0, 7, 'Dirt bank with water at the front tip'],
        [30, 'shore', 1, 7, 'Dirt bank with water at the left tip'],
        [31, 'shore', 2, 7, 'Bare dirt with a notch in the back edge'],
        [32, 'shore', 3, 7, 'Dirt bank with water at the right tip'],
        [33, 'shore', 0, 8, 'Water with a raised dirt islet at the back'],
        [34, 'shore', 1, 8, 'Open water with a dirt point on the right'],
        [35, 'shore', 2, 8, 'Open water with a small dirt patch at the front'],
        [36, 'shore', 3, 8, 'Open water with a dirt point on the left'],
        [37, 'shore', 0, 9, 'Dirt bank with an indented front-left shoreline'],
        [38, 'shore', 1, 9, 'Dirt with an indented back-left shoreline'],
        [39, 'shore', 2, 9, 'Dirt with an indented back-right shoreline'],
        [40, 'shore', 3, 9, 'Dirt bank with an indented front-right shoreline'],
        [41, 'shore', 0, 10, 'Straight dirt bank with water along the front-left edge'],
        [42, 'shore', 1, 10, 'Straight dirt bank with water along the back-left edge'],
        [43, 'shore', 2, 10, 'Straight dirt bank with water along the back-right edge'],
        [44, 'shore', 3, 10, 'Straight dirt bank with water along the front-right edge'],
        [45, 'shore', 0, 11, 'Dirt at the front and back with water on both sides'],
        [46, 'shore', 1, 11, 'Water channel between dirt banks on the left and right'],
        [47, 'water', 2, 11, 'Open water with long horizontal ripples'],
        [48, 'water', 3, 11, 'Open water with short diagonal ripples'],
        [49, 'grass', 0, 12, 'Dense grass with a pale front edge'],
        [50, 'grass', 1, 12, 'Tall grass with a bright patch on the right'],
        [51, 'grass', 2, 12, 'Uneven grass with a bright central tuft'],
        [52, 'grass', 3, 12, 'Dense grass with tall blades at the back'],
        [53, 'grass', 0, 13, 'Grass with bare dirt at the front tip'],
        [54, 'grass', 1, 13, 'Grass with bare dirt at the left tip'],
        [55, 'grass', 2, 13, 'Grass with a notch and tall blades at the back'],
        [56, 'grass', 3, 13, 'Grass with bare dirt at the right tip'],
        [57, 'grass', 0, 14, 'Bare dirt with a grassy mound at the back'],
        [58, 'grass', 1, 14, 'Bare dirt with a grass tuft on the right'],
        [59, 'grass', 2, 14, 'Bare dirt with a small grass tuft at the front'],
        [60, 'grass', 3, 14, 'Bare dirt with a grass tuft on the left'],
        [61, 'grass', 0, 15, 'Grassy mound with bare dirt around the front-left edge'],
        [62, 'grass', 1, 15, 'Grass with a curved patch of bare dirt at the back left'],
        [63, 'grass', 2, 15, 'Grass with a curved patch of bare dirt at the back right'],
        [64, 'grass', 3, 15, 'Grassy mound with bare dirt around the front-right edge'],
        [65, 'grass', 0, 16, 'Straight grass edge with bare dirt along the front left'],
        [66, 'grass', 1, 16, 'Straight grass edge with bare dirt along the back left'],
        [67, 'grass', 2, 16, 'Straight grass edge with bare dirt along the back right'],
        [68, 'grass', 3, 16, 'Straight grass edge with bare dirt along the front right'],
        [69, 'grass', 0, 17, 'Grass at the front and back with bare dirt on both sides'],
        [70, 'grass', 1, 17, 'Bare dirt strip between grass on the left and right'],
        [71, 'dirt', 2, 17, 'Bare dirt with a dark patch at the center'],
        [72, 'dirt', 3, 17, 'Bare dirt with scattered pale pebbles'],
    ];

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
        $tiles = [];
        $tileIds = [];
        foreach (self::TILES as [$id, $type, $column, $row, $name]) {
            $tiles[] = [$id, $type, $column, $row, $name, self::SHEET];
            $tileIds[$row * 4 + $column] = $id;
        }
        $this->batchInsert('{{%tiles}}', ['id', 'type', 'set_x', 'set_y', 'frame_name', 'sheet_url'], $tiles);

        $this->insert('{{%maps}}', [
            'name' => 'Default Map',
            'width' => 50,
            'length' => 50,
            'image_url' => self::SHEET,
            'atlas_longitude' => 33.72,
            'atlas_latitude' => 16.93,
        ]);
        $mapId = $this->db->getLastInsertID();

        $cells = [];
        for ($x = 0; $x < 50; $x++) {
            for ($y = 0; $y < 50; $y++) {
                $frame = $this->frameAt($x, $y);
                $cells[] = [$mapId, $tileIds[$frame], $x, $y, $this->isWalkable($frame), $frame % 4, intdiv($frame, 4)];
            }
        }
        foreach (array_chunk($cells, 500) as $batch) {
            $this->batchInsert('{{%terrains}}', ['map_id', 'tile_id', 'x', 'y', 'walkable', 'set_x', 'set_y'], $batch);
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
        // Removing the starting map or its shared tiles would cascade into player data.
        return false;
    }
}
