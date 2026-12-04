<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Foliage $model */

$this->title = 'Update Foliage: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Foliage', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="foliage-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
