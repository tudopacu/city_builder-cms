<?php

use yii\db\Migration;

/**
 * MySQL commits DDL implicitly, so a transaction cannot roll this back.
 * Every step checks the current schema instead, so a run that failed halfway can simply be re-run.
 */
class m261123_000100_add_foliage_id_to_terrains extends Migration
{
    const FK_NAME = 'fk-terrains-foliage_id';

    /**
     * {@inheritdoc}
     */
    public function up()
    {
        $schema = $this->db->getTableSchema('terrains', true);

        if ($schema->getColumn('foliage_id') === null) {
            // Nullable: most terrain tiles have no foliage
            $this->addColumn('{{%terrains}}', 'foliage_id', $this->integer()->null()->after('tile_id'));
        }

        if (!isset($schema->foreignKeys[self::FK_NAME])) {
            // SET NULL on delete: removing a foliage type just clears it from the terrain
            $this->addForeignKey(
                self::FK_NAME,
                '{{%terrains}}',
                'foliage_id',
                '{{%foliages}}',
                'id',
                'SET NULL',
                'CASCADE'
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function down()
    {
        $schema = $this->db->getTableSchema('terrains', true);

        if (isset($schema->foreignKeys[self::FK_NAME])) {
            $this->dropForeignKey(self::FK_NAME, '{{%terrains}}');
        }
        if ($schema->getColumn('foliage_id') !== null) {
            $this->dropColumn('{{%terrains}}', 'foliage_id');
        }
    }
}
