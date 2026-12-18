<?php

use yii\db\Migration;
use yii\db\Query;

class m250925_000000_ages extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function up()
    {
        $history = (new Query())->from(Yii::$app->controller->migrationTable ?? '{{%migration}}');
        if ((clone $history)->where(['version' => 'm250926_075907_user'])->exists($this->db)) {
            if (!(clone $history)->where(['version' => 'm261217_000800_early_hominin_item_icons'])->exists($this->db)) {
                throw new RuntimeException('Finish the previous CMS migration chain through m261217_000800 before applying the consolidated migrations.');
            }
            return;
        }

        // MySQL commits the CREATE separately from the age seed.
        if ($this->db->getTableSchema('{{%ages}}', true) === null) {
            $this->createTable('{{%ages}}', [
                'id' => $this->primaryKey(),
                'name' => $this->string()->notNull(),
                'period' => $this->string()->notNull(),
                'description' => $this->text(),
                'sort_order' => $this->integer()->notNull()->defaultValue(0),
                'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->dateTime(),
                'INDEX idx_ages_sort_order (sort_order)',
            ]);
        }

        if ((new Query())->from('{{%ages}}')->exists($this->db)) {
            return;
        }

        $this->batchInsert('{{%ages}}', ['id', 'sort_order', 'name', 'period', 'description'], [
            [1, 10, 'Early Hominin Age', '7 million – 2.8 million BCE', 'Early human ancestors emerge in Africa; bipedalism develops.'],
            [2, 20, 'Lower Paleolithic', '2.8 million – 300,000 BCE', 'First stone tools, early humans, hunting and controlled use of fire.'],
            [3, 30, 'Middle Paleolithic', '300,000 – 50,000 BCE', 'Advanced stone tools, organized hunting and early symbolic behavior.'],
            [4, 40, 'Upper Paleolithic', '50,000 – 10,000 BCE', 'Cave paintings, art, ornaments, advanced tools and human migration.'],
            [5, 50, 'Mesolithic', '12,000 – 8,000 BCE', 'Post-Ice Age adaptation, fishing, hunting and gathering.'],
            [6, 60, 'Neolithic', '10,000 – 4,500 BCE', 'Agriculture, animal domestication, permanent settlements and pottery.'],
            [7, 70, 'Chalcolithic', '5,000 – 3,300 BCE', 'Copper metallurgy, early metalworking societies and social hierarchies.'],
            [8, 80, 'Bronze Age', '3,300 – 1,200 BCE', 'Bronze tools, writing systems, cities, kingdoms and early empires.'],
            [9, 90, 'Iron Age', '1,200 – 500 BCE', 'Iron tools and weapons, expanding kingdoms and large-scale trade.'],
            [10, 100, 'Classical Antiquity', '500 BCE – 500 CE', 'Greek and Roman civilizations, philosophy, democracy, law and engineering.'],
            [11, 110, 'Late Antiquity', '250 – 750 CE', 'Transformation of the Roman world, spread of major religions and rise of new empires.'],
            [12, 120, 'Early Middle Ages', '500 – 1,000 CE', 'Post-Roman kingdoms, Byzantine expansion and development of feudal societies.'],
            [13, 130, 'High Middle Ages', '1,000 – 1,300 CE', 'Growing cities, universities, castles, international trade and Gothic architecture.'],
            [14, 140, 'Late Middle Ages', '1,300 – 1,500 CE', 'Plague, wars, social transformations and decline of medieval feudal structures.'],
            [15, 150, 'Renaissance', '1,400 – 1,600 CE', 'Revival of classical knowledge, art, humanism, science and architecture.'],
            [16, 160, 'Age of Exploration', '1,400 – 1,700 CE', 'Global maritime exploration, colonial expansion and interconnected trade networks.'],
            [17, 170, 'Scientific Revolution', '1,500 – 1,700 CE', 'Modern scientific methods and breakthroughs in physics, astronomy and mathematics.'],
            [18, 180, 'Enlightenment', '1,650 – 1,800 CE', 'Reason, individual rights, political philosophy and modern democratic ideas.'],
            [19, 190, 'Industrial Age', '1760 – 1900 CE', 'Steam power, factories, mechanization, railways and mass production.'],
            [20, 200, 'Electrical Age', '1870 – 1945 CE', 'Electricity, telecommunications, automobiles, aviation and modern industrial technology.'],
            [21, 210, 'Atomic Age', '1945 – 1990 CE', 'Nuclear energy, nuclear weapons, computers and rapid scientific advancement.'],
            [22, 220, 'Space Age', '1957 – Present', 'Satellites, space exploration, Moon landings and human activity beyond Earth.'],
            [23, 230, 'Information Age', '1970 – Present', 'Computers, internet, digital communication and global information networks.'],
            [24, 240, 'Biotechnology Age', '1970 – Present', 'Genetic engineering, genomics, biotechnology and advanced medicine.'],
            [25, 250, 'Artificial Intelligence Age', '2010 – Present', 'Machine learning, intelligent automation, robotics and generative AI.'],
            [26, 260, 'Intelligence Age', '2025 – 2100', 'AI becomes deeply integrated into civilization, science, industry and governance.'],
            [27, 270, 'Biological Engineering Age', '2100 – 2200', 'Advanced genetic engineering, synthetic biology, regenerative medicine and artificial organs.'],
            [28, 280, 'Planetary Civilization Age', '2200 – 2400', 'Planetary-scale infrastructure, fusion energy, climate engineering and ecosystem management.'],
            [29, 290, 'Interplanetary Age', '2400 – 2800', 'Permanent settlements across the Solar System, asteroid mining and space industries.'],
            [30, 300, 'Interstellar Civilization Age', '2800+', 'Interstellar exploration, potential settlements around other stars and advanced megastructures.'],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function down()
    {
        // A legacy installation still owns this table through its original migration.
        if (!$this->db->getTableSchema('{{%players}}', true)) {
            $this->dropTable('{{%ages}}');
        }
    }
}
