<?php

namespace app\models;

use yii\db\ActiveRecord;
use yii\db\Query;

class Research extends ActiveRecord
{
    private $submittedMaterials;

    public static function tableName()
    {
        return 'researches';
    }

    public function rules()
    {
        return [
            ['name', 'trim'],
            [['name', 'age_id', 'cost_item_id', 'cost_quantity', 'duration_seconds'], 'required'],
            ['name', 'string', 'max' => 255],
            [['parent_id', 'building_level_id', 'item_id', 'branch_slot'], 'default', 'value' => null],
            [['age_id', 'parent_id', 'building_level_id', 'item_id', 'cost_item_id', 'cost_quantity', 'duration_seconds'], 'integer', 'min' => 1, 'max' => 2147483647],
            ['branch_slot', 'integer', 'min' => 1, 'max' => 3],
            ['building_level_id', 'unique'],
            ['item_id', 'unique'],
            ['materialQuantities', 'safe'],
            ['age_id', 'validateTree'],
        ];
    }

    public function getAdditionalCosts()
    {
        return $this->hasMany(ResearchAdditionalCost::class, ['research_id' => 'id'])->orderBy('item_id');
    }

    public function getMaterialQuantities(): array
    {
        if ($this->submittedMaterials !== null) {
            return is_array($this->submittedMaterials) ? $this->submittedMaterials : [];
        }
        $costs = $this->cost_item_id ? [$this->cost_item_id => $this->cost_quantity] : [];
        if (!$this->isNewRecord) {
            foreach ($this->additionalCosts as $cost) {
                $costs[$cost->item_id] = $cost->quantity;
            }
        }
        return $costs;
    }

    public function setMaterialQuantities($values): void
    {
        $this->submittedMaterials = $values ?? [];
    }

    public function beforeValidate()
    {
        if (!parent::beforeValidate()) {
            return false;
        }
        if ($this->submittedMaterials === null) {
            return true;
        }

        $costs = [];
        foreach ($this->getMaterialQuantities() as $item => $quantity) {
            if ($quantity === '' || $quantity === '0' || $quantity === 0) {
                continue;
            }
            $range = ['options' => ['min_range' => 1, 'max_range' => 2147483647]];
            if (!filter_var($item, FILTER_VALIDATE_INT, $range) || !filter_var($quantity, FILTER_VALIDATE_INT, $range)) {
                $this->addError('materialQuantities', 'Enter a positive whole number for each material.');
                return false;
            }
            $costs[$item] = (int)$quantity;
        }
        if (!$costs) {
            $this->addError('materialQuantities', 'Choose at least one payment material.');
            return false;
        }
        $this->submittedMaterials = $costs;
        if ($this->cost_item_id === null || !isset($costs[$this->cost_item_id])) {
            $this->cost_item_id = array_key_first($costs);
        }
        $this->cost_quantity = $costs[$this->cost_item_id];
        return true;
    }

    public function transactions()
    {
        return [self::SCENARIO_DEFAULT => self::OP_INSERT | self::OP_UPDATE];
    }

    public function afterSave($insert, $changedAttributes)
    {
        if ($this->submittedMaterials !== null) {
            ResearchAdditionalCost::deleteAll(['research_id' => $this->id]);
            $rows = [];
            foreach ($this->submittedMaterials as $item => $quantity) {
                if ($item != $this->cost_item_id) {
                    $rows[] = [$this->id, $item, $quantity];
                }
            }
            if ($rows) {
                self::getDb()->createCommand()->batchInsert(ResearchAdditionalCost::tableName(),
                    ['research_id', 'item_id', 'quantity'], $rows)->execute();
            }
            $this->submittedMaterials = null;
            unset($this->additionalCosts);
        }
        parent::afterSave($insert, $changedAttributes);
    }

    public function validateTree()
    {
        if ($this->hasErrors()) {
            return;
        }
        $order = array_flip(array_keys(Age::getDropdownList()));
        $age = $order[$this->age_id] ?? null;
        if ($age === null) {
            $this->addError('age_id', 'Choose an existing age.');
            return;
        }
        $ancestors = $this->validatePosition();
        $this->validateReward($order, $age);
        $this->validatePayment($order, $age, $ancestors);
        $this->validateStructureChange();
    }

    private function validatePosition(): array
    {
        $ancestors = [];
        for ($parent = $this->parent_id; $parent; $parent = $node->parent_id) {
            $node = self::findOne($parent);
            if (!$node || $node->age_id != $this->age_id || !$node->branch_slot || $parent == $this->id || isset($ancestors[$parent])) {
                $this->addError('parent_id', 'Choose a prerequisite in the same age outside this branch.');
                return [];
            }
            $ancestors[$parent] = true;
        }
        $siblings = self::find()->where(['age_id' => $this->age_id, 'parent_id' => $this->parent_id, 'branch_slot' => $this->branch_slot]);
        if (!$this->isNewRecord) {
            $siblings->andWhere(['<>', 'id', $this->id]);
        }
        if ($siblings->exists()) {
            $this->addError('branch_slot', 'This branch position is occupied.');
        }
        return $ancestors;
    }

    private function validateReward(array $order, int $age): void
    {
        if ($this->branch_slot === null) {
            if ($this->parent_id || $this->item_id || $this->building_level_id || $age === count($order) - 1) {
                $this->addError('branch_slot', 'An age final needs a following age and has no individual prerequisite or reward.');
            }
        } elseif ((bool)$this->item_id === (bool)$this->building_level_id) {
            $this->addError('item_id', 'Choose one resource or one building level. Level one unlocks the building.');
        } elseif ($this->item_id) {
            $item = Item::findOne($this->item_id);
            if (!$item || $item->age_id != $this->age_id) {
                $this->addError('item_id', 'Choose a resource belonging to this age.');
            }
        } else {
            $level = BuildingLevel::find()->with('building')->where(['id' => $this->building_level_id])->one();
            if (!$level || $order[$level->building->age_id] > $age || ($level->level == 1 && $level->building->age_id != $this->age_id)) {
                $this->addError('building_level_id', 'Unlock a building in its own age. Higher levels may belong to a later age.');
            }
        }
    }

    private function validatePayment(array $order, int $age, array $ancestors): void
    {
        foreach ($this->getMaterialQuantities() as $itemId => $quantity) {
            $cost = Item::findOne($itemId);
            $grant = self::findOne(['item_id' => $itemId]);
            if (!$cost || $itemId == $this->item_id ||
                (!$grant && $order[$cost->age_id] !== 0) ||
                ($grant && $order[$grant->age_id] >= $age && !isset($ancestors[$grant->id])
                    && !($this->branch_slot === null && $grant->age_id == $this->age_id))) {
                $field = $this->submittedMaterials === null ? 'cost_item_id' : 'materialQuantities';
                $this->addError($field, ($cost->name ?? 'Unknown material') . ' must be available before this research.');
            }
        }
        // Making a payment resource a reward must keep every existing payer reachable.
        if ($this->item_id && ($this->isNewRecord || $this->item_id != $this->getOldAttribute('item_id') || $this->age_id != $this->getOldAttribute('age_id'))) {
            foreach (self::paidWith($this->item_id)->all() as $payer) {
                if ($order[$payer->age_id] > $age || ($payer->age_id == $this->age_id && $payer->branch_slot === null)) {
                    continue;
                }
                $parent = $payer->parent_id;
                while ($parent && $parent != $this->id) {
                    $parent = self::findOne($parent)->parent_id;
                }
                if (!$parent || $payer->age_id != $this->age_id) {
                    $this->addError('item_id', 'This resource already pays for research outside this branch.');
                    break;
                }
            }
        }
        $previousItem = $this->getOldAttribute('item_id');
        if ($previousItem && $previousItem != $this->item_id &&
            $order[Item::findOne($previousItem)->age_id] > 0 &&
            self::paidWith($previousItem)->exists()) {
            $this->addError('item_id', 'This later-age resource pays for other research and must keep its unlock.');
        }
    }

    private static function paidWith($itemId)
    {
        $additional = ResearchAdditionalCost::find()->select('research_id')->where(['item_id' => $itemId]);
        return self::find()->where(['or', ['cost_item_id' => $itemId], ['id' => $additional]]);
    }

    private function validateStructureChange(): void
    {
        $structure = ['age_id', 'parent_id', 'branch_slot', 'item_id', 'building_level_id'];
        if (!$this->isNewRecord && $this->getDirtyAttributes($structure) &&
            (self::find()->where(['parent_id' => $this->id])->exists() ||
             (new Query())->from('player_researches')->where(['research_id' => $this->id])->exists())) {
            // Form IDs are strings while database IDs may be integers.
            foreach ($structure as $attribute) {
                if ($this->$attribute != $this->getOldAttribute($attribute)) {
                    $this->addError($attribute, 'This research already has successors or player progress. Its position and reward are fixed.');
                }
            }
        }
    }

    public function getParent()
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    public function getCostItem()
    {
        return $this->hasOne(Item::class, ['id' => 'cost_item_id']);
    }

    public function getAge()
    {
        return $this->hasOne(Age::class, ['id' => 'age_id']);
    }
}
