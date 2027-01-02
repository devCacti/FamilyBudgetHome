<?php

namespace api\modules\v1\controllers;

use common\components\Role;
use common\models\MembroFamilia;
use common\models\Orcamento;
use common\models\Rendimento;

class RendimentoController extends BaseApiController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = $this->bearerAuthBehavior();
        $behaviors['access'] = $this->roleAccessBehavior([
            $this->roleAccessRule(
                ['view', 'view-rendimento', 'create', 'update', 'patch', 'delete'],
                [Role::Owner, Role::Leader, Role::Member]
            ),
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
        $verbs['view-rendimento'] = ['GET'];
        $verbs['create'] = ['POST'];
        $verbs['update'] = ['PUT'];
        $verbs['patch'] = ['PATCH'];
        $verbs['delete'] = ['DELETE'];
        return $verbs;
    }

    /**
     * Normaliza o campo booleano/inteiro `mensal` para 0 ou 1, devolvendo null se inválido.
     *
     * @param mixed $value
     * @return int|null
     */
    private function normalizeMensal($value): ?int
    {
        if (is_bool($value)) {
            return (int) $value;
        }
        if ($value === 0 || $value === 1 || $value === '0' || $value === '1') {
            return (int) $value;
        }
        return null;
    }

    /**
     * Verifica se o utilizador autenticado tem papel de Leader ou Owner.
     */
    private function isLeaderOrOwner(): bool
    {
        $role = Role::get($this->user->id);
        return $role === Role::Owner || $role === Role::Leader;
    }

    /**
     * Verifica se o utilizador autenticado pode aceder/gerir o rendimento especificado.
     */
    private function userCanAccessRendimento(Rendimento $rendimento): bool
    {
        if ($this->isLeaderOrOwner()) {
            return true;
        }

        return (int) $rendimento->id_criador === (int) $this->user->id;
    }

    // GET v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos
    public function actionView($familiaId, $orcamentoId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $query = $orcamento->getRendimentos();
        if (!$this->isLeaderOrOwner()) {
            $query->andWhere(['id_criador' => $this->user->id]);
        }

        $rendimentos = $query->all();

        if (empty($rendimentos)) {
            return $this->error('Nenhum rendimento encontrado para este orçamento.', 404);
        }

        return $this->success($rendimentos, 'Rendimentos do orçamento da família encontrados com sucesso.', 200);
    }

    // GET v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    public function actionViewRendimento($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        if (!is_numeric($rendimentoId) || (int) $rendimentoId <= 0) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        $rendimento = Rendimento::findOne([
            'id' => (int) $rendimentoId,
            'id_orcamento' => $orcamento->id,
            'deleted_at' => null,
        ]);

        if ($rendimento === null) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        if (!$this->userCanAccessRendimento($rendimento)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para aceder a este rendimento.', 403);
        }

        return $this->success($rendimento, 'Rendimento do orçamento da família encontrado com sucesso.', 200);
    }

    // POST v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos
    // Body: { "nome": "Salário", "valor": 2000.00, "mensal": false }
    public function actionCreate($familiaId, $orcamentoId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        $mensal = 0;
        if (array_key_exists('mensal', $bodyParams) && $bodyParams['mensal'] !== null) {
            $normalized = $this->normalizeMensal($bodyParams['mensal']);
            if ($normalized === null) {
                return $this->error('Erro ao criar o rendimento.', 422, [
                    'mensal' => ['O campo mensal deve ser booleano (0 ou 1).'],
                ]);
            }
            $mensal = $normalized;
        }

        $now = time();
        $rendimento = new Rendimento();
        $rendimento->id_orcamento = $orcamento->id;
        $rendimento->id_criador = $this->user->id;
        $rendimento->nome = $bodyParams['nome'] ?? null;
        $rendimento->valor = $bodyParams['valor'] ?? null;
        $rendimento->mensal = $mensal;
        $rendimento->created_at = $now;
        $rendimento->updated_at = $now;

        if (!$rendimento->validate()) {
            return $this->error('Erro ao criar o rendimento.', 422, $rendimento->getErrors());
        }

        if ((float) $rendimento->valor <= 0) {
            return $this->error('Erro ao criar o rendimento.', 422, [
                'valor' => ['O valor do rendimento deve ser maior que zero.'],
            ]);
        }

        if (!$rendimento->save(false)) {
            return $this->error('Erro ao criar o rendimento.', 500, $rendimento->getErrors() ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao"],
            'rendimento',
            'created',
            $rendimento->id,
            $familiaId,
            $orcamento->id
        );

        return $this->success($rendimento, 'Rendimento criado com sucesso.', 201);
    }

    // PUT v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    // Body: { "nome": "Novo Salário", "valor": 2500.00, "mensal": true }
    public function actionUpdate($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        if (!is_numeric($rendimentoId) || (int) $rendimentoId <= 0) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        $rendimento = Rendimento::findOne([
            'id' => (int) $rendimentoId,
            'id_orcamento' => $orcamento->id,
            'deleted_at' => null,
        ]);

        if ($rendimento === null) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        if (!$this->userCanAccessRendimento($rendimento)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para editar este rendimento.', 403);
        }

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        if (array_key_exists('mensal', $bodyParams)) {
            $normalized = $this->normalizeMensal($bodyParams['mensal']);
            if ($normalized === null) {
                return $this->error('Erro ao atualizar o rendimento.', 422, [
                    'mensal' => ['O campo mensal deve ser booleano (0 ou 1).'],
                ]);
            }
            $rendimento->mensal = $normalized;
        }

        $rendimento->nome = $bodyParams['nome'] ?? null;
        $rendimento->valor = $bodyParams['valor'] ?? null;
        $rendimento->updated_at = time();

        if (!$rendimento->validate()) {
            return $this->error('Erro ao atualizar o rendimento.', 422, $rendimento->getErrors());
        }

        if ((float) $rendimento->valor <= 0) {
            return $this->error('Erro ao atualizar o rendimento.', 422, [
                'valor' => ['O valor do rendimento deve ser maior que zero.'],
            ]);
        }

        if (!$rendimento->save(false)) {
            return $this->error('Erro ao atualizar o rendimento.', 500, $rendimento->getErrors() ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao"],
            'rendimento',
            'updated',
            $rendimento->id,
            $familiaId,
            $orcamento->id
        );

        return $this->success($rendimento, 'Rendimento atualizado com sucesso.', 200);
    }

    // PATCH v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    public function actionPatch($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        if (!is_numeric($rendimentoId) || (int) $rendimentoId <= 0) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        $rendimento = Rendimento::findOne([
            'id' => (int) $rendimentoId,
            'id_orcamento' => $orcamento->id,
            'deleted_at' => null,
        ]);

        if ($rendimento === null) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        if (!$this->userCanAccessRendimento($rendimento)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para editar este rendimento.', 403);
        }

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        if (array_key_exists('nome', $bodyParams)) {
            $rendimento->nome = $bodyParams['nome'];
        }
        if (array_key_exists('valor', $bodyParams)) {
            $rendimento->valor = $bodyParams['valor'];
        }
        if (array_key_exists('mensal', $bodyParams)) {
            $normalized = $this->normalizeMensal($bodyParams['mensal']);
            if ($normalized === null) {
                return $this->error('Erro ao atualizar o rendimento.', 422, [
                    'mensal' => ['O campo mensal deve ser booleano (0 ou 1).'],
                ]);
            }
            $rendimento->mensal = $normalized;
        }

        $rendimento->updated_at = time();

        if (!$rendimento->validate()) {
            return $this->error('Erro ao atualizar o rendimento.', 422, $rendimento->getErrors());
        }

        if ((float) $rendimento->valor <= 0) {
            return $this->error('Erro ao atualizar o rendimento.', 422, [
                'valor' => ['O valor do rendimento deve ser maior que zero.'],
            ]);
        }

        if (!$rendimento->save(false)) {
            return $this->error('Erro ao atualizar o rendimento.', 500, $rendimento->getErrors() ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao"],
            'rendimento',
            'updated',
            $rendimento->id,
            $familiaId,
            $orcamento->id
        );

        return $this->success($rendimento, 'Rendimento atualizado com sucesso.', 200);
    }

    // DELETE v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    public function actionDelete($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        if (!is_numeric($rendimentoId) || (int) $rendimentoId <= 0) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        $rendimento = Rendimento::findOne([
            'id' => (int) $rendimentoId,
            'id_orcamento' => $orcamento->id,
            'deleted_at' => null,
        ]);

        if ($rendimento === null) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        if (!$this->userCanAccessRendimento($rendimento)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para eliminar este rendimento.', 403);
        }

        $now = time();
        $rendimento->deleted_at = $now;
        $rendimento->updated_at = $now;

        if (!$rendimento->save(false)) {
            return $this->error('Erro ao eliminar o rendimento.', 500, $rendimento->getErrors() ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao"],
            'rendimento',
            'deleted',
            $rendimento->id,
            $familiaId,
            $orcamento->id
        );

        return $this->success($rendimento, 'Rendimento eliminado com sucesso.', 200);
    }
}
