<?php

namespace frontend\controllers;

use common\models\Orcamento;
use Yii;

class OrcamentoController extends \yii\web\Controller
{
    public function actionIndex()
    {
        $familia = Yii::$app->user->identity->familia;

        $orcamento = Orcamento::getOrCreateCurrent($familia->id);
        $totalRendimentos = $orcamento->getTotalRendimentos();

        return $this->render('index', [
            'model' => $orcamento,
            'totalRendimentos' => $totalRendimentos
        ]);
    }
}
