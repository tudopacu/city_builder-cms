<?php

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $age_id
 * @property int $x
 * @property int $y
 * @property string $image_url
 * @property-read string $created_at
 * @property-read string $updated_at
 * @property-read Age $age
 */
class ConstructionSite extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%construction_sites}}';
    }

    public function rules(): array
    {
        return [
            ['image_url', 'trim'],
            [['age_id', 'x', 'y', 'image_url'], 'required'],
            ['age_id', 'integer'],
            ['age_id', 'exist', 'targetClass' => Age::class, 'targetAttribute' => 'id'],
            [['x', 'y'], 'integer', 'min' => 1, 'max' => 65535],
            ['image_url', 'string', 'max' => 255],
            ['image_url', 'match', 'pattern' => '~^/[^/]~', 'message' => 'Enter a path on the game image server, starting with /.'],
            ['x', 'unique', 'targetAttribute' => ['age_id', 'x', 'y'],
                'message' => 'This age already has a construction site with these dimensions.'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'age_id' => 'Age',
            'x' => 'X (tiles)',
            'y' => 'Y (tiles)',
            'image_url' => 'Image URL',
        ];
    }

    public function getAge(): ActiveQuery
    {
        return $this->hasOne(Age::class, ['id' => 'age_id']);
    }
}
