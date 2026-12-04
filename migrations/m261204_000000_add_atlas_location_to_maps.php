<?php

use yii\db\Migration;

class m261204_000000_add_atlas_location_to_maps extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%maps}}', 'atlas_longitude', $this->decimal(9, 6)->null());
        $this->addColumn('{{%maps}}', 'atlas_latitude', $this->decimal(8, 6)->null());
        $this->addColumn('{{%maps}}', 'icon_url', $this->string()->null());

        // Preserve the current Nubia marker location for the existing first map.
        $firstMap = (new \yii\db\Query())->from('{{%maps}}')->select('id')->orderBy(['id' => SORT_ASC])->scalar($this->db);
        if ($firstMap !== false) {
            $this->update('{{%maps}}', ['atlas_longitude' => 33.72, 'atlas_latitude' => 16.93], ['id' => $firstMap]);
        }
    }

    public function safeDown()
    {
        $this->dropColumn('{{%maps}}', 'icon_url');
        $this->dropColumn('{{%maps}}', 'atlas_latitude');
        $this->dropColumn('{{%maps}}', 'atlas_longitude');
    }
}
