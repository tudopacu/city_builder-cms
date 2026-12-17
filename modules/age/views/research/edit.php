<?php

use app\models\Age;
use app\models\BuildingLevel;
use app\models\Item;
use app\models\Research;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = $model->isNewRecord ? 'Create research' : 'Edit research';
$ages = Age::getDropdownList();
$items = ArrayHelper::map(Item::find()->orderBy('name')->all(), 'id', function ($item) use ($ages) {
    return $ages[$item->age_id] . ' / ' . $item->name;
});
$levels = ArrayHelper::map(BuildingLevel::find()->with('building')->orderBy('building_id, level')->all(), 'id', function ($level) {
    return $level->building->name . ' / Level ' . $level->level;
});
$parents = ArrayHelper::map(Research::find()->where(['not', ['branch_slot' => null]])->all(), 'id', function ($node) use ($ages) {
    return $ages[$node->age_id] . ' / ' . $node->name;
});
?>
<h1><?= Html::encode($this->title) ?></h1>
<?php $form = ActiveForm::begin(); ?>
<?= $form->errorSummary($model) ?>
<?= $form->field($model, 'name') ?>
<?= $form->field($model, 'age_id')->dropDownList($ages)->label('Age') ?>
<?= $form->field($model, 'parent_id')->dropDownList($parents, ['prompt' => 'Age entry'])->label('Prerequisite') ?>
<?= $form->field($model, 'branch_slot')->dropDownList([1 => 'First', 2 => 'Second', 3 => 'Third'], ['prompt' => 'Age final'])->label('Branch position') ?>
<?= $form->field($model, 'building_level_id')->dropDownList($levels, ['prompt' => 'None'])->label('Building or level to unlock') ?>
<?= $form->field($model, 'item_id')->dropDownList($items, ['prompt' => 'None'])->label('Resource to unlock') ?>
<fieldset class="mb-3">
    <legend>Research materials</legend>
    <p>Enter the quantity of each material this research consumes. Leave unused materials blank.</p>
    <?php $costs = $model->materialQuantities; ?>
    <div class="row">
        <?php foreach ($items as $itemId => $label): ?>
            <div class="col-md-4 mb-2">
                <?= Html::label(Html::encode($label), 'material-' . $itemId) ?>
                <?= Html::input('number', $model->formName() . '[materialQuantities][' . $itemId . ']',
                    is_scalar($costs[$itemId] ?? null) ? $costs[$itemId] : '', [
                        'id' => 'material-' . $itemId, 'class' => 'form-control', 'min' => 0, 'max' => 2147483647,
                    ]) ?>
            </div>
        <?php endforeach; ?>
    </div>
</fieldset>
<?= $form->field($model, 'duration_seconds')->input('number', ['min' => 1]) ?>
<?= Html::submitButton('Save research', ['class' => 'btn btn-success']) ?>
<?php ActiveForm::end(); ?>
