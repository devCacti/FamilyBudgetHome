<?php

namespace frontend\controllers;

class MembrosController extends \yii\web\Controller
{
    public function actionIndex()
    {
        return $this->render('index');
    }

}
