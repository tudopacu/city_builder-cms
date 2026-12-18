<?php

use yii\db\Migration;

class m250926_111121_map extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%maps}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'image_url' => $this->string(),
            'width' => $this->integer()->notNull(),
            'length' => $this->integer()->notNull(),
            'tile_x' => $this->smallInteger()->unsigned()->notNull()->defaultValue(0),
            'tile_y' => $this->smallInteger()->unsigned()->notNull()->defaultValue(0),
            'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->timestamp(),
            'atlas_longitude' => $this->decimal(9, 6),
            'atlas_latitude' => $this->decimal(8, 6),
            'icon_url' => $this->string(),
        ]);

        $this->createIndex('idx-maps-name', '{{%maps}}', 'name', true);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%maps}}');
    }
}
