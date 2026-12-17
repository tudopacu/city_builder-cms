<?php

namespace app\models;

use yii\db\Query;

/**
 * This is the model class for table "building_levels".
 *
 * @property int $id
 * @property int $building_id
 * @property int $level
 * @property int $build_time_seconds
 * @property string|null $image_url
 * @property int $capacity
 * @property int $population_capacity Population this building provides while it exists (housing)
 * @property int $population_cost Population this building uses while it exists
 *
 * @property Building $building
 */
class BuildingLevel extends CoreModel
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'building_levels';
    }

    public $materialCosts;

    public function getSavedMaterialCosts(): array
    {
        return (new Query())->from('building_level_costs')->where(['building_level_id' => $this->id])
            ->select(['quantity', 'item_id'])->indexBy('item_id')->column();
    }

    public function validateMaterials($attribute): void
    {
        $costs = $this->materialCosts ?? $this->getSavedMaterialCosts();
        if (!is_array($costs)) {
            $this->addError($attribute, 'Enter whole item quantities.');
            return;
        }
        $selected = [];
        foreach ($costs as $id => $quantity) {
            if ($quantity === '' || $quantity === '0' || $quantity === 0) {
                continue;
            }
            if (!ctype_digit((string)$id) || filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) === false) {
                $this->addError($attribute, 'Enter a positive whole number for each material.');
                return;
            }
            $selected[(int)$id] = (int)$quantity;
        }
        if ((int)$this->level > 1 && !$selected) {
            $this->addError($attribute, 'An upgrade needs at least one material.');
        } elseif ($selected && (int)Item::find()->where(['id' => array_keys($selected)])->count() !== count($selected)) {
            $this->addError($attribute, 'Choose existing items.');
        }
        $this->materialCosts = $selected;
    }

    public function transactions()
    {
        return [self::SCENARIO_DEFAULT => self::OP_INSERT | self::OP_UPDATE];
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        if ($this->materialCosts === null) {
            return;
        }
        $db = self::getDb();
        $db->createCommand()->delete('building_level_costs', ['building_level_id' => $this->id])->execute();
        foreach ($this->materialCosts as $item => $quantity) {
            $db->createCommand()->insert('building_level_costs', [
                'building_level_id' => $this->id, 'item_id' => $item, 'quantity' => $quantity,
            ])->execute();
        }
    }

    public function rules()
    {
        return [
            [['image_url'], 'default', 'value' => null],
            [['building_id', 'level', 'build_time_seconds', 'capacity'], 'required'],
            [['building_id', 'level', 'capacity'], 'integer'],
            ['build_time_seconds', 'integer', 'min' => 0],
            ['build_time_seconds', 'integer', 'min' => 1, 'when' => static fn($model) => (int)$model->level > 1,
                'whenClient' => "function () { return Number(document.getElementById('buildinglevel-level').value) > 1; }"],
            ['materialCosts', 'validateMaterials', 'skipOnEmpty' => false],
            [['population_capacity', 'population_cost'], 'default', 'value' => 0],
            [['population_capacity', 'population_cost'], 'integer', 'min' => 0],
            [['image_url'], 'string', 'max' => 255],
            [['building_id'], 'exist', 'skipOnError' => true, 'targetClass' => Building::class, 'targetAttribute' => ['building_id' => 'id']],
            [['created_at', 'updated_at'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'building_id' => 'Building',
            'level' => 'Level',
            'build_time_seconds' => 'Build Time in Seconds',
            'image_url' => 'Image Url',
            'capacity' => 'Capacity',
            'population_capacity' => 'Population Provided (housing)',
            'population_cost' => 'Population Used',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[Building]].
     *
     * @return \yii\db\ActiveQuery|BuildingQuery
     */
    public function getBuilding()
    {
        return $this->hasOne(Building::class, ['id' => 'building_id']);
    }

    /**
     * {@inheritdoc}
     * @return BuildingLevelQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new BuildingLevelQuery(get_called_class());
    }

}
