<?php

use app\models\Age;
use kartik\daterange\DateRangePicker;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var app\models\ConstructionSiteSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Construction Sites';
$this->params['breadcrumbs'][] = ['label' => 'Ages', 'url' => ['/age']];
$this->params['breadcrumbs'][] = $this->title;

$dateColumn = static fn (string $attribute) => [
    'attribute' => $attribute,
    'format' => 'datetime',
    'filter' => DateRangePicker::widget([
        'model' => $searchModel,
        'attribute' => $attribute . '_range',
        'convertFormat' => true,
        'pluginOptions' => [
            'timePicker' => true,
            'timePicker24Hour' => true,
            'timePickerIncrement' => 15,
            'locale' => ['format' => 'Y-m-d H:i', 'separator' => ' - '],
        ],
    ]),
];
?>
<div class="construction-site-index">
    <h1><?= Html::encode($this->title) ?></h1>

    <p><?= Html::a('Create Construction Site', ['create'], ['class' => 'btn btn-success']) ?></p>

    <?php Pjax::begin(); ?>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            'id',
            ['attribute' => 'age_id', 'value' => 'age.name', 'filter' => Age::getDropdownList()],
            'x',
            'y',
            [
                'attribute' => 'image_url',
                'format' => 'raw',
                'value' => fn ($model) => $this->render('_image', ['model' => $model, 'width' => 96]),
            ],
            $dateColumn('created_at'),
            $dateColumn('updated_at'),
            ['class' => ActionColumn::class],
        ],
    ]) ?>
    <?php Pjax::end(); ?>
</div>
