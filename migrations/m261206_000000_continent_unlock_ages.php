<?php

use yii\db\Migration;
use yii\db\Query;

class m261206_000000_continent_unlock_ages extends Migration
{
    public function safeUp()
    {
        $ages = (new Query())->select('id')->from('{{%ages}}')
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->column($this->db);
        if (count($ages) < 2) {
            throw new RuntimeException('Continent unlocks need a starting age and at least one later age.');
        }
        $this->addColumn('{{%players}}', 'age_id', $this->integer()->notNull()->defaultValue((int) $ages[0]));
        $this->addForeignKey('fk_players_age', '{{%players}}', 'age_id', '{{%ages}}', 'id', 'RESTRICT', 'CASCADE');

        $this->createTable('{{%continent_unlocks}}', [
            'continent' => $this->string(32)->notNull(),
            'required_age_id' => $this->integer()->notNull(),
            'PRIMARY KEY (continent)',
        ]);
        $this->addForeignKey('fk_continent_unlock_age', '{{%continent_unlocks}}', 'required_age_id',
            '{{%ages}}', 'id', 'RESTRICT', 'CASCADE');
        $continents = ['asia', 'europe', 'oceania', 'north-america', 'south-america', 'antarctica'];
        foreach ($continents as $i => $continent) {
            $this->insert('{{%continent_unlocks}}', [
                'continent' => $continent,
                'required_age_id' => $ages[min($i + 1, count($ages) - 1)],
            ]);
        }
    }

    public function safeDown()
    {
        $this->dropTable('{{%continent_unlocks}}');
        $this->dropForeignKey('fk_players_age', '{{%players}}');
        $this->dropColumn('{{%players}}', 'age_id');
    }
}
