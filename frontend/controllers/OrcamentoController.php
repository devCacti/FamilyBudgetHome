<?php

namespace frontend\controllers;

use common\models\Orcamento;
use Yii;

class OrcamentoController extends \yii\web\Controller
{
    public function actionIndex()
    {
        $familia = Yii::$app->user->identity->familia;

        $orcamento = Orcamento::getCurrent($familia->id) ?? Orcamento::createCurrent($familia->id);
        if ($orcamento === null) {
            Yii::$app->session->setFlash('error', 'Não foi possível obter o orçamento deste mês.');
            return $this->redirect(['familia/index']);
        }

        $totalRendimentos = $orcamento->getTotalRendimentos();

        return $this->render('index', [
            'model' => $orcamento,
            'totalRendimentos' => $totalRendimentos
        ]);
    }
}
