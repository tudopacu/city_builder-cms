<?php

use yii\db\Migration;
use yii\db\Query;

class m261207_000000_seed_grass_and_water_tiles extends Migration
{
    private const SHEET = '/images/maps/grass_and_water.png';
    // Zero-based (column, row). The sheet has no paved road; use a dirt track
    // for the existing road role so building placement rules stay the same.
    private const MOCK_FRAMES = [
        'grass' => [0, 0],
        'water' => [2, 5],
        'dirt' => [0, 6],
        'road' => [3, 6],
    ];

    public function up()
    {
        // MySQL commits DDL implicitly. Add the entire schema in one statement
        // and run the catalog replacement in its own transaction.
        if ($this->db->getTableSchema('tiles', true)->getColumn('sheet_url') === null) {
            $this->execute('ALTER TABLE {{%tiles}}
                ADD COLUMN sheet_url VARCHAR(255) NULL,
                ADD COLUMN set_x SMALLINT UNSIGNED NULL,
                ADD COLUMN set_y SMALLINT UNSIGNED NULL,
                ADD COLUMN frame_name VARCHAR(100) NULL,
                ADD UNIQUE INDEX uq_tiles_sheet_frame (sheet_url, set_x, set_y)');
        }

        $this->db->transaction(function () {
            $mocks = [];
            foreach (self::MOCK_FRAMES as $type => $frame) {
                $ids = (new Query())->select('id')->from('{{%tiles}}')
                    ->where(['type' => $type, 'sheet_url' => null])->column($this->db);
                if (count($ids) > 1) {
                    throw new RuntimeException("Multiple unassigned '$type' tiles; cannot identify the original mock.");
                }
                if ($ids) {
                    $mocks[$type] = (int) $ids[0];
                }
            }

            // Fresh installations have a seeded Default Map with no sheet yet.
            $this->update('{{%maps}}', ['image_url' => self::SHEET], ['name' => 'Default Map', 'image_url' => null]);
            $otherSheet = (new Query())->from(['t' => '{{%terrains}}'])
                ->innerJoin(['m' => '{{%maps}}'], 'm.id = t.map_id')
                ->where(['t.tile_id' => array_values($mocks)])
                ->andWhere(['or', ['m.image_url' => null], ['<>', 'm.image_url', self::SHEET]]);
            if ($otherSheet->exists($this->db)) {
                throw new RuntimeException('A mock tile is used on a different spritesheet. Reassign it before migrating.');
            }

            for ($y = 0; $y < 18; $y++) {
                for ($x = 0; $x < 4; $x++) {
                    [$type, $name] = $this->describeFrame($x, $y);
                    $values = ['type' => $type, 'frame_name' => $name, 'sheet_url' => self::SHEET, 'set_x' => $x, 'set_y' => $y];
                    if (isset($mocks[$type]) && self::MOCK_FRAMES[$type] === [$x, $y]) {
                        // Replace the mock in place: deleting its ID would cascade
                        // to terrains and erase placed cells and their foliage.
                        $this->update('{{%tiles}}', $values, ['id' => $mocks[$type]]);
                        $this->update('{{%terrains}}', ['set_x' => $x, 'set_y' => $y], ['tile_id' => $mocks[$type]]);
                    } else {
                        $this->insert('{{%tiles}}', $values);
                    }
                }
            }
        });
    }

    private function describeFrame(int $x, int $y): array
    {
        // Three 4 × 6 transition sets. Each starts with four land variants,
        // followed by 18 transitions and two variants of the second surface.
        [$land, $base] = [['grass', 'water'], ['dirt', 'water'], ['grass', 'dirt']][intdiv($y, 6)];
        $index = ($y % 6) * 4 + $x;
        if ([$x, $y] === self::MOCK_FRAMES['road']) {
            return ['road', 'Dirt track'];
        }
        if ($index < 4) {
            return [$land, sprintf('%s over %s · land %d', ucfirst($land), $base, $index + 1)];
        }
        if ($index >= 22) {
            return [$base, sprintf('%s over %s · base %d', ucfirst($land), $base, $index - 21)];
        }
        $type = $base === 'water' ? 'shore' : 'grass';
        return [$type, sprintf('%s to %s · transition %02d', ucfirst($land), $base, $index - 3)];
    }

    public function down()
    {
        echo "The original random terrain frame coordinates cannot be reconstructed. Restore a pre-migration backup to revert.\n";
        return false;
    }
}
