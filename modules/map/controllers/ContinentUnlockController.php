<?php

namespace app\modules\map\controllers;

use app\models\Age;
use app\models\ContinentUnlock;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class ContinentUnlockController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['@']]],
            ],
        ];
    }

    public function actionIndex()
    {
        $rules = ContinentUnlock::find()->orderBy('continent')->indexBy('continent')->all();
        if ($this->request->isPost) {
            $key = $this->request->post('continent');
            if (!is_string($key) || !isset($rules[$key])) {
                throw new NotFoundHttpException('Unknown continent.');
            }
            $rule = $rules[$key];
            $rule->required_age_id = $this->request->post('required_age_id');
            if ($rule->save()) {
                return $this->refresh();
            }
        }
        return $this->render('index', ['rules' => $rules, 'ages' => Age::getDropdownList()]);
    }
}
