<?php

namespace tests\unit\views;

use app\models\Research;
use app\models\User;
use app\modules\age\age;
use Codeception\Test\Unit;
use Yii;
use yii\helpers\Html;

class ResearchIndexTest extends Unit
{
    public function testShowsPrerequisitesForRootsChildrenAndAgeFinals()
    {
        $app = Yii::$app;
        $app->setModule('age', ['class' => age::class, 'layout' => false]);
        $app->user->setIdentity(new User(['id' => 1]));
        $app->request->setUrl('/age/research');

        $child = Research::find()->where(['not', ['parent_id' => null]])->one();
        $this->assertNotNull($child);
        $root = Research::find()->where(['parent_id' => null])->andWhere(['not', ['branch_slot' => null]])->one();
        $final = Research::findOne(['branch_slot' => null]);
        $this->assertNotNull($root);
        $this->assertNotNull($final);

        // Match the web entry point, where Yii promotes PHP deprecations to exceptions.
        $reporting = error_reporting(E_ALL);
        set_error_handler([$app->errorHandler, 'handleError']);
        try {
            foreach ([[$root, 'Age entry'], [$child, $child->parent->name], [$final, 'All research in this age']] as [$node, $prerequisite]) {
                $app->request->setQueryParams(['ResearchSearch' => ['age_id' => $node->age_id, 'name' => $node->name]]);
                $html = $app->runAction('age/research/index');
                $this->assertStringContainsString('class="grid-view"', $html);
                $this->assertStringContainsString('data-key="' . $node->id . '"', $html);
                $this->assertStringContainsString('<td>' . Html::encode($prerequisite) . '</td>', $html);
            }
        } finally {
            restore_error_handler();
            error_reporting($reporting);
        }
    }
}
