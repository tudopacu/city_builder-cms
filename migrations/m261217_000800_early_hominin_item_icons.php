<?php

use yii\db\Migration;
use yii\db\Query;

class m261217_000800_early_hominin_item_icons extends Migration
{
    private const ICONS = [
        'Branches' => 'branches',
        'Cobbles' => 'cobbles',
        'Wild Berries' => 'wild_berries',
        'Carcass' => 'carcass',
        'Raw Meat' => 'raw_meat',
        'Raw Hides' => 'raw_hides',
        'Bone & Antler' => 'bone_and_antler',
        'Red Ochre' => 'red_ochre',
        'Sharp Flakes' => 'sharp_flakes',
        'Handaxes' => 'handaxes',
        'Cooked Meat' => 'cooked_meat',
        'Dried Meat' => 'dried_meat',
        'Cured Hides' => 'cured_hides',
        'Ochre Pigment' => 'ochre_pigment',
    ];

    public function up()
    {
        // MySQL commits schema changes separately. Allow a retry after the rename.
        if ($this->db->getTableSchema('items', true)->getColumn('icon_url')) {
            $this->renameColumn('items', 'icon_url', 'image_url');
        }
        $this->db->transaction(function () {
            $age = (new Query())->select('id')->from('ages')->where(['name' => 'Early Hominin Age'])->scalar($this->db);
            if ($age === false) {
                throw new RuntimeException('Early Hominin Age is missing.');
            }
            foreach (self::ICONS as $name => $file) {
                $this->update('items', ['image_url' => "/images/items/early_hominin/$file.png"], ['age_id' => $age, 'name' => $name]);
            }
        });

        if (getenv('REDIS_HOST')) {
            $config = require __DIR__ . '/../config/redis.php';
            $redis = Yii::createObject($config + ['connectionTimeout' => 2, 'dataTimeout' => 2]);
            $redis->executeCommand('DEL', ['v2:items:all', 'v3:items:all', 'v4:items:all']);
            $redis->close();
        }
    }

    public function down()
    {
        return false; // Previous custom icon paths are not recorded.
    }
}
