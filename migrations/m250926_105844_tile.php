<?php

use yii\db\Migration;

class m250926_105844_tile extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%tiles}}', [
            'id' => $this->primaryKey(),
            'type' => $this->string()->notNull(),
            'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->timestamp(),
            'sheet_url' => $this->string(),
            'set_x' => $this->smallInteger()->unsigned(),
            'set_y' => $this->smallInteger()->unsigned(),
            'frame_name' => $this->string(100),
            'UNIQUE INDEX uq_tiles_sheet_frame (sheet_url, set_x, set_y)',
        ]);

        $this->createIndex('idx-tiles-type', '{{%tiles}}', 'type');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%tiles}}');
    }
}
