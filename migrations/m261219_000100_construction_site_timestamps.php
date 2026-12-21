<?php

use yii\db\Migration;

class m261219_000100_construction_site_timestamps extends Migration
{
    public function safeUp()
    {
        // Existing rows receive the migration time because their history was not recorded.
        $this->execute('ALTER TABLE {{%construction_sites}}
            ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
    }

    public function safeDown()
    {
        $this->execute('ALTER TABLE {{%construction_sites}} DROP COLUMN updated_at, DROP COLUMN created_at');
    }
}
