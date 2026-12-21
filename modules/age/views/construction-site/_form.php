<?php

use app\models\Age;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\ConstructionSite $model */

$imageBase = rtrim(IMAGE_BASE_URL, '/');
$this->registerJs(<<<'JS'
const field = document.getElementById('constructionsite-image_url');
const preview = document.getElementById('site-image-preview');
const updatePreview = () => {
    const path = field.value.trim();
    preview.hidden = !/^\/[^/]/.test(path);
    if (preview.hidden) {
        preview.removeAttribute('src');
    } else {
        preview.src = preview.dataset.baseUrl + path;
    }
};
let timer;
field.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(updatePreview, 200);
});
updatePreview();
JS);
?>
<div class="construction-site-form">
    <?php $form = ActiveForm::begin(); ?>
    <?= $form->field($model, 'age_id')->dropDownList(Age::getDropdownList(), ['prompt' => 'Select an age']) ?>
    <?= $form->field($model, 'x')->input('number', ['min' => 1, 'max' => 65535]) ?>
    <?= $form->field($model, 'y')->input('number', ['min' => 1, 'max' => 65535]) ?>
    <?= $form->field($model, 'image_url')->textInput([
        'maxlength' => true,
        'placeholder' => '/images/construction_sites/early_hominin/2x2.png',
    ]) ?>
    <p>
        <img id="site-image-preview" data-base-url="<?= Html::encode($imageBase) ?>"
             width="192" class="img-fluid" alt="Construction site preview" hidden>
    </p>
    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
