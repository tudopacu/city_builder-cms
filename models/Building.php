<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "buildings".
 *
 * @property int $id
 * @property int $age_id
 * @property string $name
 * @property string $image_url
 * @property string|null $description
 * @property int $width
 * @property int $length
 * @property int $building_category_id
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Age $age
 * @property BuildingCategory $buildingCategory
 * @property BuildingLevel[] $buildingLevels
 * @property PlayerBuilding[] $playerBuildings
 * @property BuildingProduction[] $buildingProductions
 * @property BuildingConstructionCost[] $buildingConstructionCosts
 * @property BuildingWorker[] $buildingWorkers
 */
class Building extends CoreModel
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'buildings';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['image_url', 'description', 'updated_at'], 'default', 'value' => null],
            [['name', 'width', 'length', 'building_category_id', 'age_id'], 'required'],
            [['description'], 'string'],
            [['width', 'length'], 'integer', 'min' => 2],
            [['building_category_id', 'age_id'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['name', 'image_url'], 'string', 'max' => 255],
            [['age_id'], 'exist', 'skipOnError' => true, 'targetClass' => Age::class, 'targetAttribute' => ['age_id' => 'id']],
            [['building_category_id'], 'exist', 'skipOnError' => true, 'targetClass' => BuildingCategory::class, 'targetAttribute' => ['building_category_id' => 'id']],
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
            'description' => 'Description',
            'width' => 'Width',
            'length' => 'Length',
            'building_category_id' => 'Building Category ID',
            'age_id' => 'Age',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[Age]].
     *
     * @return \yii\db\ActiveQuery|AgeQuery
     */
    public function getAge()
    {
        return $this->hasOne(Age::class, ['id' => 'age_id']);
    }

    /**
     * Gets query for [[BuildingCategory]].
     *
     * @return \yii\db\ActiveQuery|BuildingCategoryQuery
     */
    public function getBuildingCategory()
    {
        return $this->hasOne(BuildingCategory::class, ['id' => 'building_category_id']);
    }

    /**
     * Gets query for [[BuildingLevels]].
     *
     * @return \yii\db\ActiveQuery|BuildingLevelQuery
     */
    public function getBuildingLevels()
    {
        return $this->hasMany(BuildingLevel::class, ['building_id' => 'id']);
    }

    /**
     * Gets query for [[PlayerBuildings]].
     *
     * @return \yii\db\ActiveQuery|PlayerBuildingQuery
     */
    public function getPlayerBuildings()
    {
        return $this->hasMany(PlayerBuilding::class, ['building_id' => 'id']);
    }

    /**
     * Gets query for [[BuildingProductions]].
     *
     * @return \yii\db\ActiveQuery|BuildingProductionQuery
     */
    public function getBuildingProductions()
    {
        return $this->hasMany(BuildingProduction::class, ['building_id' => 'id']);
    }
  
     /**
     * Gets query for [[BuildingConstructionCosts]].
     *
     * @return \yii\db\ActiveQuery|BuildingConstructionCostQuery
     */
    public function getBuildingConstructionCosts()
    {
        return $this->hasMany(BuildingConstructionCost::class, ['building_id' => 'id']);
    }

    /**
     * Gets query for [[BuildingWorkers]].
     *
     * @return \yii\db\ActiveQuery|BuildingWorkerQuery
     */
    public function getBuildingWorkers()
    {
        return $this->hasMany(BuildingWorker::class, ['building_id' => 'id']);
    }

    /**
     * {@inheritdoc}
     * @return BuildingQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new BuildingQuery(get_called_class());
    }

}
