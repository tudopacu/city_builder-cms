<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Foliage $model */

$this->title = 'Create Foliage';
$this->params['breadcrumbs'][] = ['label' => 'Foliage', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="foliage-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
