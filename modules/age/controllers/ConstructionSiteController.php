<?php

namespace app\modules\age\controllers;

use app\controllers\BaseController;
use app\models\ConstructionSite;
use app\models\ConstructionSiteSearch;
use Yii;
use yii\db\Exception;
use yii\db\IntegrityException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class ConstructionSiteController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['@']]],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['delete' => ['POST']],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $searchModel = new ConstructionSiteSearch();
        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->search($this->request->queryParams),
        ]);
    }

    public function actionView(int $id): string
    {
        return $this->render('view', ['model' => $this->findModel($id)]);
    }

    public function actionCreate(): string|Response
    {
        $model = new ConstructionSite();
        if ($this->request->isPost && $model->load($this->request->post()) && $this->saveSite($model)) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id): string|Response
    {
        $model = $this->findModel($id);
        if ($this->request->isPost && $model->load($this->request->post()) && $this->saveSite($model)) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id): Response
    {
        $this->findModel($id)->delete();
        $this->invalidateBuildingCatalog();
        return $this->redirect(['index']);
    }

    private function saveSite(ConstructionSite $model): bool
    {
        try {
            if (!$model->save()) {
                return false;
            }
        } catch (IntegrityException $error) {
            // An age or footprint can change between validation and the write.
            if ($model->validate()) {
                throw $error;
            }
            return false;
        }
        $this->invalidateBuildingCatalog();
        return true;
    }

    private function findModel(int $id): ConstructionSite
    {
        return ConstructionSite::findOne($id) ?? throw new NotFoundHttpException('Construction site not found.');
    }

    private function invalidateBuildingCatalog(): void
    {
        try {
            $this->deleteRedisKeysByPrefix('v*:buildings:all');
        } catch (Exception $error) {
            // The database write has committed. The API also expires this catalog by TTL.
            Yii::warning($error->getMessage(), __METHOD__);
        }
    }
}
