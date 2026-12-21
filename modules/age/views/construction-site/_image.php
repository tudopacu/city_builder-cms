<?php

use yii\helpers\Html;

/** @var app\models\ConstructionSite $model */
/** @var int $width */

$url = rtrim(IMAGE_BASE_URL, '/') . $model->image_url;
?>
<?= Html::a(Html::encode($model->image_url), $url, ['data-pjax' => '0']) ?>
<?= Html::img($url, [
    'class' => 'd-block img-fluid mt-1',
    'width' => $width,
    'alt' => "{$model->age->name} construction site, {$model->x} × {$model->y} tiles",
]) ?>
