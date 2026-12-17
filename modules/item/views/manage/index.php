<?php

use app\models\Age;
use app\models\Item;
use kartik\daterange\DateRangePicker;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\widgets\Pjax;
/** @var yii\web\View $this */
/** @var app\models\ItemSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Items';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="item-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Create Item', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php Pjax::begin(); ?>
    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            [
                'attribute' => 'id',
                'filter' => Html::input('number', $searchModel->formName() . '[id]', $searchModel->id, ['class' => 'form-control']),
            ],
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
            [
                'attribute' => 'type',
                'filter' => Html::activeDropDownList($searchModel, 'type', Item::ITEM_TYPES, ['class' => 'form-control', 'prompt' => 'All']),
            ],
            [
                'attribute' => 'is_tradeable',
                'format' => 'boolean',
                'filter' => Html::activeDropDownList($searchModel, 'is_tradeable', [1 => 'Yes', 0 => 'No'], ['class' => 'form-control', 'prompt' => 'All']),
            ],
            [
                'attribute' => 'age_id',
                'filter' => Html::activeDropDownList(
                    $searchModel,
                    'age_id',
                    Age::getDropdownList(),
                    ['class' => 'form-control', 'prompt' => 'All']
                ),
                'value' => function ($model) {
                    return $model->age->name ?? '(not set)';
                },
            ],
            [
                'attribute' => 'created_at',
                'format' => 'datetime',
                'filter' => DateRangePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'created_at_range',
                    'convertFormat' => true,
                    'pluginOptions' => [
                        'timePicker' => true,
                        'timePicker24Hour' => true,
                        'timePickerIncrement' => 15,
                        'locale' => [
                            'format' => 'Y-m-d H:i',
                            'separator' => ' - ',
                        ],
                    ],
                ]),
            ],
            [
                'attribute' => 'updated_at',
                'format' => 'datetime',
                'filter' => DateRangePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'updated_at_range',
                    'convertFormat' => true,
                    'pluginOptions' => [
                        'timePicker' => true,
                        'timePicker24Hour' => true,
                        'timePickerIncrement' => 15,
                        'locale' => [
                            'format' => 'Y-m-d H:i',
                            'separator' => ' - ',
                        ],
                    ],
                ]),
            ],
            [
                'class' => ActionColumn::className(),
                'template' => '{view} {update} {delete} {view-recipe}',
                'urlCreator' => function ($action, $model, $key, $index) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                },
                'buttons' => [
                    'view-recipe' => function ($url, $model, $key) {
                        if ($model->type === 'compound') {
                            return Html::a(
                                '<i class="fas fa-book"></i>',
                                ['/item/item-recipe/view-by-item', 'itemId' => $model->id],
                                [
                                    'title' => 'View Recipe',
                                    'data-pjax' => '0',
                                ]
                            );
                        }
                    },
                ],
            ],
        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
