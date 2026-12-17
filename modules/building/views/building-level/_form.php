<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\BuildingLevel $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="building-level-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'building_id')->textInput() ?>

    <?= $form->field($model, 'level')->textInput() ?>

    <?= $form->field($model, 'build_time_seconds')->input('number', ['min' => 0, 'step' => 1]) ?>

    <fieldset>
        <legend>Level materials</legend>
        <?= Html::error($model, 'materialCosts', ['class' => 'help-block']) ?>
        <?php $costs = $model->materialCosts ?? $model->getSavedMaterialCosts(); ?>
        <?php foreach (\app\models\Item::find()->select(['name', 'id'])->orderBy('name')->indexBy('id')->column() as $id => $name): ?>
            <label>
                <?= Html::encode($name) ?>
                <?= Html::input('number', Html::getInputName($model, "materialCosts[$id]"), $costs[$id] ?? '',
                    ['min' => 0, 'step' => 1, 'class' => 'form-control']) ?>
            </label>
        <?php endforeach; ?>
    </fieldset>

    <?= $form->field($model, 'image_url')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'capacity')->textInput(['type' => 'number']) ?>

    <?= $form->field($model, 'population_capacity')
        ->textInput(['type' => 'number', 'min' => 0])
        ->hint('Set on housing buildings: how much population this building adds while it exists.') ?>

    <?= $form->field($model, 'population_cost')
        ->textInput(['type' => 'number', 'min' => 0])
        ->hint('Population this building uses while it exists. It cannot be built without enough free population.') ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
