<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Terrain $model */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Terrains', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="terrain-view">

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
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            [
                'attribute' => 'map_id',
                'value' => function ($model) {
                    return $model->map->name ?? '(not set)';
                },
            ],
            [
                'attribute' => 'tile_id',
                'value' => function ($model) {
                    return $model->tile->type ?? '(not set)';
                },
            ],
            [
                'attribute' => 'foliage_id',
                'format' => 'raw',
                'value' => function ($model) {
                    if (!$model->foliage) return '(not set)';
                    $link = Html::a(Html::encode($model->foliage->name), ['/map/foliage/view', 'id' => $model->foliage_id]);
                    if (!$model->foliage->image_url) return $link;
                    return $link . ' ' . Html::img(IMAGE_BASE_URL . $model->foliage->image_url, ['style' => 'max-width:150px;max-height:150px;']);
                },
            ],
            'x',
            'y',
            'created_at',
            'updated_at',
        ],
    ]) ?>

</div>
