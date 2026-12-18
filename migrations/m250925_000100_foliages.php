<?php

use yii\db\Migration;

class m250925_000100_foliages extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function up()
    {
        // MySQL commits DDL implicitly: guard the step so a failed run can be re-run
        if ($this->db->getTableSchema('{{%foliages}}', true) === null) {
            $this->createTable('{{%foliages}}', [
                'id' => $this->primaryKey(),
                'name' => $this->string()->notNull(),
                'image_url' => $this->string(),
                'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->dateTime(),
            ]);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function down()
    {
        // A legacy installation still owns this table through its original migration.
        if (!$this->db->getTableSchema('{{%terrains}}', true)) {
            $this->dropTable('{{%foliages}}');
        }
    }
}
