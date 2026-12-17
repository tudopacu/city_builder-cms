<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\PlayerInventory $model */

$this->title = 'Player Inventory #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Player Inventories', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="player-inventory-view">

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
                'attribute' => 'player_id',
                'value' => $model->player ? $model->player->username : $model->player_id,
            ],
            [
                'attribute' => 'player_building_id',
                'value' => function($m) {
                    if ($m->playerBuilding && $m->playerBuilding->building) {
                        return 'Building #' . $m->player_building_id . ' - ' . $m->playerBuilding->building->name;
                    }
                    return $m->player_building_id;
                },
            ],
            [
                'attribute' => 'map_id',
                'value' => $model->map ? $model->map->name : $model->map_id,
            ],
            'capacity',
            'created_at',
            'updated_at',
        ],
    ]) ?>

    <h3>Inventory contents</h3>
    <?php if ($model->playerInventoryItems): ?>
        <?= DetailView::widget([
            'model' => $model,
            'attributes' => array_map(function ($input) {
                if (!$input->item) {
                    return ['label' => 'Quantity #' . $input->quantity, 'value' => $input->quantity];
                }
                $item = $input->item;
                $label = Html::encode($item->name);
                if ($item->image_url) {
                    $fullUrl = IMAGE_BASE_URL . $item->image_url;
                    $label .= ' ' . Html::a(Html::img($fullUrl, ['style' => 'max-width:30px;max-height:30px;']), $fullUrl);
                }
                return ['label' => $label, 'format' => 'raw', 'value' => $input->quantity, 'encodeLabel' => false];
            }, $model->playerInventoryItems),
        ]) ?>
    <?php else: ?>
        <p class="text-muted">No items in this inventory.</p>
    <?php endif; ?>

</div>
