<?php

namespace app\models;

use yii\db\ActiveRecord;

class ContinentUnlock extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%continent_unlocks}}';
    }

    public function rules()
    {
        return [
            ['required_age_id', 'required'],
            ['required_age_id', 'integer'],
            ['required_age_id', 'exist', 'targetClass' => Age::class, 'targetAttribute' => 'id'],
        ];
    }
}
