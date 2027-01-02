<?php

namespace api\modules\v1\controllers;

use common\models\MembroFamilia;
use common\models\Familia;
use common\models\Orcamento;
use common\components\Role;

class OrcamentoController extends BaseApiController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = $this->bearerAuthBehavior();
        $behaviors['access'] = $this->roleAccessBehavior([
            $this->roleAccessRule(['view', 'view-orcamento', 'create'], [Role::Leader, Role::Owner]),
        ]);

        return $behaviors;
    }

    /**
     * Define os métodos HTTP permitidos para cada ação.
     *
     * @return array
     */
    protected function verbs()
    {
        $verbs = parent::verbs();
        $verbs['view'] = ['GET'];
        $verbs['view-orcamento'] = ['GET'];
        $verbs['create'] = ['POST'];
        return $verbs;
    }

    // GET v1/familia/<familia-id>/orcamentos
    public function actionView($familiaId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if ($familia === null) {
            return $this->error('Família não encontrada.', 404);
        }

        $orcamentos = $familia->getOrcamentos()
            ->andWhere(['deleted_at' => null])
            ->all();

        if (empty($orcamentos)) {
            return $this->error('Nenhum orçamento encontrado para esta família.', 404);
        }

        return $this->success(
            $orcamentos,
            "Orçamentos da família com ID $familiaId obtidos com sucesso.",
            200
        );
    }

    // GET v1/familia/<familia-id>/orcamentos/<orcamento-id>
    public function actionViewOrcamento($familiaId, $orcamentoId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Orçamento não encontrado.', 404);
        }

        $orcamentoId = (int) $orcamentoId;
        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);

        if ($orcamento === null) {
            return $this->error('Orçamento não encontrado.', 404);
        }

        return $this->success($orcamento, 'Orçamento da família encontrado com sucesso.', 200);
    }

    // POST v1/familia/<familia-id>/orcamentos
    public function actionCreate($familiaId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if ($familia === null) {
            return $this->error('Família não encontrada.', 404);
        }

        $thisMonth = (int) date('n');
        $thisYear = (int) date('Y');

        if (Orcamento::isThisMonthYearExists($familiaId, $thisMonth, $thisYear)) {
            return $this->error('Já existe um orçamento para este mês e ano.', 400);
        }

        $orcamento = Orcamento::createOrcamento($familiaId, $thisMonth, $thisYear);

        if (!$orcamento->save()) {
            return $this->error('Erro ao criar o orçamento. O orçamento não foi guardado.', 422, $orcamento->errors);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao"],
            'orcamento',
            'created',
            $orcamento->id,
            $familiaId,
            $orcamento->id
        );

        return $this->success($orcamento, "Novo orçamento para a família com ID $familiaId criado com sucesso.", 201);
    }
}
