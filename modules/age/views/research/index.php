<?php

use app\models\Age;
use app\models\Research;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var app\models\ResearchSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Research';
$this->params['breadcrumbs'][] = $this->title;
?>
<h1><?= Html::encode($this->title) ?></h1>
<p><?= Html::a('Create research', ['edit'], ['class' => 'btn btn-success']) ?></p>

<?php Pjax::begin(); ?>
<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
        [
            'attribute' => 'age_id',
            'label' => 'Age',
            'value' => 'age.name',
            'filter' => Age::getDropdownList(),
        ],
        [
            'attribute' => 'name',
            'label' => 'Research',
            'format' => 'raw',
            'value' => static function (Research $node) {
                return Html::a(Html::encode($node->name), ['edit', 'id' => $node->id], ['data-pjax' => '0']);
            },
        ],
        [
            'label' => 'Prerequisite',
            'value' => static function (Research $node) {
                if ($node->branch_slot === null) {
                    return 'All research in this age';
                }
                return $node->parent->name ?? 'Age entry';
            },
        ],
        [
            'attribute' => 'cost_quantity',
            'label' => 'Resource cost',
            'filterInputOptions' => ['class' => 'form-control', 'placeholder' => 'Total units'],
            'value' => static function (Research $node) {
                $materials = [$node->cost_quantity . ' × ' . $node->costItem->name];
                foreach ($node->additionalCosts as $cost) {
                    $materials[] = $cost->quantity . ' × ' . $cost->item->name;
                }
                return implode(', ', $materials);
            },
        ],
        [
            'attribute' => 'duration_seconds',
            'label' => 'Duration',
            'value' => static function (Research $node) {
                return $node->duration_seconds . ' s';
            },
        ],
    ],
]) ?>
<?php Pjax::end(); ?>
