<?php

namespace app\models;

use yii\db\ActiveRecord;

class ResearchAdditionalCost extends ActiveRecord
{
    public static function tableName()
    {
        return 'research_additional_costs';
    }

    public function getItem()
    {
        return $this->hasOne(Item::class, ['id' => 'item_id']);
    }
}
