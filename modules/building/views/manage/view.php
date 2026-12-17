<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Building $model */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Buildings', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="building-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Delete', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Are you sure you want to delete this item?',
                'method' => 'post',
            ],
        ]) ?>
        <?= Html::a('Add Construction Cost', ['building-construction-cost/create', 'building_id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Add Construction Production', ['building-production/create', 'building_id' => $model->id], ['class' => 'btn btn-primary']) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'name',
            [
                'attribute' => 'image_url',
                'format' => 'raw',
                'value' => function ($model) {
                    if (!$model->image_url) return '';
                    $fullUrl = IMAGE_BASE_URL . $model->image_url;
                    return Html::a($model->image_url, $fullUrl) . ' ' .
                        Html::a(Html::img($fullUrl, ['style' => 'max-width:150px;max-height:150px;']), $fullUrl);
                },
            ],
            'description:ntext',
            'width',
            'length',
            [
                'attribute' => 'building_category_id',
                'label' => 'Building Category',
                'value' => function ($model) {
                    return $model->buildingCategory->name ?? '(not set)';
                },
            ],
            [
                'attribute' => 'age_id',
                'value' => function ($model) {
                    return $model->age->name ?? '(not set)';
                },
            ],
            'created_at',
            'updated_at',
        ],
    ]) ?>

    <h3>Construction Costs</h3>
    <?php if ($model->buildingConstructionCosts): ?>
        <?= DetailView::widget([
            'model' => $model,
            'attributes' => array_map(function ($input) {
                if (!$input->item) {
                    return ['label' => 'Item #' . $input->item_id, 'value' => $input->quantity];
                }
                $item = $input->item;
                $label = Html::encode($item->name);
                if ($item->image_url) {
                    $fullUrl = IMAGE_BASE_URL . $item->image_url;
                    $label .= ' ' . Html::a(Html::img($fullUrl, ['style' => 'max-width:30px;max-height:30px;']), $fullUrl);
                }
                return ['label' => $label, 'value' => $input->quantity, 'encodeLabel' => false];
            }, $model->buildingConstructionCosts),
        ]) ?>
    <?php else: ?>
        <p class="text-muted">No costs defined for this building.</p>
    <?php endif; ?>

    <h3>Building production</h3>
    <?php if ($model->buildingProductions): ?>
        <?= DetailView::widget([
            'model' => $model,
            'attributes' => array_map(function ($input) {
                if (!$input->item) {
                    return ['label' => 'Item #' . $input->item_id, 'value' => $input->quantity];
                }
                $item = $input->item;
                $label = Html::encode($item->name);
                if ($item->image_url) {
                    $fullUrl = IMAGE_BASE_URL . $item->image_url;
                    $label .= ' ' . Html::a(Html::img($fullUrl, ['style' => 'max-width:30px;max-height:30px;']), $fullUrl);
                }
                return ['label' => $label, 'value' => $input->quantity, 'encodeLabel' => false];
            }, $model->buildingProductions),
        ]) ?>
    <?php else: ?>
        <p class="text-muted">No production items defined for this building.</p>
    <?php endif; ?>

</div>
