<?php

namespace app\modules\age\controllers;

use app\controllers\BaseController;
use app\models\Research;
use app\models\ResearchSearch;
use Yii;
use yii\db\IntegrityException;
use yii\filters\AccessControl;
use yii\web\NotFoundHttpException;

class ResearchController extends BaseController
{
    public function behaviors()
    {
        return ['access' => [
            'class' => AccessControl::class,
            'rules' => [['allow' => true, 'roles' => ['@']]],
        ]];
    }

    public function actionIndex()
    {
        $searchModel = new ResearchSearch();
        return $this->render('index', [
            'dataProvider' => $searchModel->search($this->request->queryParams),
            'searchModel' => $searchModel,
        ]);
    }

    public function actionEdit($id = null)
    {
        $model = $id === null ? new Research() : Research::findOne((int)$id);
        if (!$model) {
            throw new NotFoundHttpException('Research not found.');
        }
        if ($this->request->isPost) {
            try {
                $saved = Yii::$app->db->transaction(function ($db) use ($model) {
                    // Serialize graph edits so two reparentings cannot create a cycle.
                    $db->createCommand('SELECT id FROM ages ORDER BY id FOR UPDATE')->queryColumn();
                    if (!$model->isNewRecord && !$model->refresh()) {
                        throw new NotFoundHttpException('Research not found.');
                    }
                    return $model->load($this->request->post()) && $model->save();
                });
                if ($saved) {
                    return $this->redirect(['index']);
                }
            } catch (IntegrityException $e) {
                $model->addError('branch_slot', 'The reward or branch position is already in use. Reload and try again.');
            }
        }
        return $this->render('edit', ['model' => $model]);
    }
}
