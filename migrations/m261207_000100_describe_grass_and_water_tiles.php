<?php

use yii\db\Migration;

class m261207_000100_describe_grass_and_water_tiles extends Migration
{
    private const SHEET = '/images/maps/grass_and_water.png';

    // Indexed by spritesheet row, then column. Front is the bottom point
    // of the diamond as drawn. Repeated artwork has the same description.
    private const NAMES = [
        // Grass and water.
        ['Dense grass with a pale front edge', 'Tall grass with a bright patch on the right',
            'Uneven grass with a bright central tuft', 'Dense grass with tall blades at the back'],
        ['Grassy bank with water at the front tip', 'Grassy bank with water at the left tip',
            'Grass with a notch and tall blades at the back', 'Grassy bank with water at the right tip'],
        ['Water with a grassy islet at the back', 'Open water with a grassy point on the right',
            'Open water with a small grass tuft at the front', 'Open water with a grassy point on the left'],
        ['Grassy bank with an indented front-left shoreline', 'Grass with an indented back-left shoreline',
            'Grass with an indented back-right shoreline', 'Grassy bank with an indented front-right shoreline'],
        ['Straight grassy bank with water along the front-left edge', 'Straight grassy bank with water along the back-left edge',
            'Straight grassy bank with water along the back-right edge', 'Straight grassy bank with water along the front-right edge'],
        ['Grass at the front and back with water on both sides', 'Water channel between grass on the left and right',
            'Open water with a broad band of ripples', 'Open water with scattered short ripples'],

        // Dirt and water.
        ['Bare dirt with a cluster of pale pebbles', 'Bare dirt with a dark patch left of center',
            'Bare dirt with a darker patch at the back', 'Bare dirt with a pale pebble near the back'],
        ['Dirt bank with water at the front tip', 'Dirt bank with water at the left tip',
            'Bare dirt with a notch in the back edge', 'Dirt bank with water at the right tip'],
        ['Water with a raised dirt islet at the back', 'Open water with a dirt point on the right',
            'Open water with a small dirt patch at the front', 'Open water with a dirt point on the left'],
        ['Dirt bank with an indented front-left shoreline', 'Dirt with an indented back-left shoreline',
            'Dirt with an indented back-right shoreline', 'Dirt bank with an indented front-right shoreline'],
        ['Straight dirt bank with water along the front-left edge', 'Straight dirt bank with water along the back-left edge',
            'Straight dirt bank with water along the back-right edge', 'Straight dirt bank with water along the front-right edge'],
        ['Dirt at the front and back with water on both sides', 'Water channel between dirt banks on the left and right',
            'Open water with long horizontal ripples', 'Open water with short diagonal ripples'],

        // Grass and dirt.
        ['Dense grass with a pale front edge', 'Tall grass with a bright patch on the right',
            'Uneven grass with a bright central tuft', 'Dense grass with tall blades at the back'],
        ['Grass with bare dirt at the front tip', 'Grass with bare dirt at the left tip',
            'Grass with a notch and tall blades at the back', 'Grass with bare dirt at the right tip'],
        ['Bare dirt with a grassy mound at the back', 'Bare dirt with a grass tuft on the right',
            'Bare dirt with a small grass tuft at the front', 'Bare dirt with a grass tuft on the left'],
        ['Grassy mound with bare dirt around the front-left edge', 'Grass with a curved patch of bare dirt at the back left',
            'Grass with a curved patch of bare dirt at the back right', 'Grassy mound with bare dirt around the front-right edge'],
        ['Straight grass edge with bare dirt along the front left', 'Straight grass edge with bare dirt along the back left',
            'Straight grass edge with bare dirt along the back right', 'Straight grass edge with bare dirt along the front right'],
        ['Grass at the front and back with bare dirt on both sides', 'Bare dirt strip between grass on the left and right',
            'Bare dirt with a dark patch at the center', 'Bare dirt with scattered pale pebbles'],
    ];

    public function safeUp()
    {
        $this->renameFrames(false);
    }

    public function safeDown()
    {
        $this->renameFrames(true);
    }

    private function renameFrames(bool $restore): void
    {
        foreach (self::NAMES as $y => $row) {
            foreach ($row as $x => $description) {
                $seedName = $this->seedName($x, $y);
                $this->update('{{%tiles}}', ['frame_name' => $restore ? $seedName : $description], [
                    'sheet_url' => self::SHEET,
                    'set_y' => $y,
                    'set_x' => $x,
                    'frame_name' => $restore ? $description : $seedName,
                ]);
            }
        }
    }

    // Labels generated by the preceding migration. Matching the old label
    // in both directions preserves manual renames.
    private function seedName(int $x, int $y): string
    {
        if ($x === 3 && $y === 6) {
            return 'Dirt track';
        }
        [$land, $base] = [['Grass', 'water'], ['Dirt', 'water'], ['Grass', 'dirt']][intdiv($y, 6)];
        $index = ($y % 6) * 4 + $x;
        if ($index < 4) {
            return sprintf('%s over %s · land %d', $land, $base, $index + 1);
        }
        if ($index >= 22) {
            return sprintf('%s over %s · base %d', $land, $base, $index - 21);
        }
        return sprintf('%s to %s · transition %02d', $land, $base, $index - 3);
    }
}
