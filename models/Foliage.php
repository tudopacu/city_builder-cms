<?php

namespace app\models;

use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "foliages".
 *
 * @property int $id
 * @property string $name
 * @property string|null $image_url
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Terrain[] $terrains
 */
class Foliage extends CoreModel
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'foliages';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['image_url', 'updated_at'], 'default', 'value' => null],
            [['name'], 'required'],
            [['created_at', 'updated_at'], 'safe'],
            [['name', 'image_url'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'image_url' => 'Image Url',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Foliages as [id => name], for dropdowns.
     *
     * @return array
     */
    public static function getDropdownList()
    {
        return ArrayHelper::map(self::find()->select(['id', 'name'])->orderBy(['name' => SORT_ASC])->all(), 'id', 'name');
    }

    /**
     * Gets query for [[Terrains]].
     *
     * @return \yii\db\ActiveQuery|TerrainQuery
     */
    public function getTerrains()
    {
        return $this->hasMany(Terrain::class, ['foliage_id' => 'id']);
    }

    /**
     * {@inheritdoc}
     * @return FoliageQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new FoliageQuery(get_called_class());
    }
}
