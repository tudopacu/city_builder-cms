<?php

use yii\helpers\Html;

$this->title = 'Continent unlock ages';
$this->params['breadcrumbs'][] = $this->title;
?>
<h1><?= Html::encode($this->title) ?></h1>
<p>Africa is open from the start. Each other continent becomes visible when a player reaches its required age.</p>
<?php foreach ($rules as $key => $rule): ?>
    <?= Html::beginForm('', 'post', ['class' => 'mb-3']) ?>
    <?= Html::hiddenInput('continent', $key) ?>
    <?= Html::label(Html::encode(ucwords(str_replace('-', ' ', $key))), 'unlock-' . $key) ?>
    <?= Html::dropDownList('required_age_id', $rule->required_age_id, $ages, ['id' => 'unlock-' . $key]) ?>
    <?= Html::submitButton('Save', ['class' => 'btn btn-primary']) ?>
    <?= Html::error($rule, 'required_age_id') ?>
    <?= Html::endForm() ?>
<?php endforeach; ?>
