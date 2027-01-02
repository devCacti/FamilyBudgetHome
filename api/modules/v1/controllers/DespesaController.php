<?php

namespace api\modules\v1\controllers;

use common\models\MembroFamilia;
use common\models\Familia;
use common\models\Despesa;
use common\models\Orcamento;
use common\models\Bolsa;
use common\components\Role;

class DespesaController extends BaseApiController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = $this->bearerAuthBehavior();
        $behaviors['access'] = $this->roleAccessBehavior([
            $this->roleAccessRule(
                ['view', 'create', 'update', 'patch', 'delete'],
                [Role::Member, Role::Leader, Role::Owner]
            ),
        ]);

        return $behaviors;
    }

    /**
     * Configura os métodos HTTP permitidos para cada ação do controller.
     *
     * @return array
     */
    protected function verbs()
    {
        $verbs = parent::verbs();

        $verbs['view'] = ['GET'];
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
     * Verifica se o utilizador autenticado tem acesso à bolsa especificada.
     */
    private function userCanAccessBolsa(Bolsa $bolsa): bool
    {
        $role = Role::get($this->user->id);
        if ($role === Role::Owner || $role === Role::Leader) {
            return true;
        }

        return $bolsa->getUsers()->andWhere(['id' => $this->user->id])->exists();
    }

    /**
     * Verifica se o utilizador autenticado pode editar/apagar a despesa especificada.
     */
    private function userCanManageDespesa(Despesa $despesa): bool
    {
        $role = Role::get($this->user->id);
        if ($role === Role::Owner || $role === Role::Leader) {
            return true;
        }

        return (int) $despesa->id_criador === (int) $this->user->id;
    }

    /**
     * Verifica os limites configurados na família (bolsa e orçamento).
     *
     * @return array|null Retorna resposta de erro se exceder limite, ou null se válido.
     */
    private function validateLimits(Orcamento $orcamento, Bolsa $bolsa, float $valor, ?int $excludeDespesaId = null): ?array
    {
        $familia = Familia::findOne(['id' => $orcamento->id_familia, 'deleted_at' => null]);
        if ($familia === null) {
            return null;
        }

        if (!$familia->permitir_exceder_bolsa) {
            $queryBolsa = $bolsa->getDespesas()->andWhere(['deleted_at' => null]);
            if ($excludeDespesaId !== null) {
                $queryBolsa->andWhere(['<>', 'id', $excludeDespesaId]);
            }
            $totalDespesasBolsa = (float) ($queryBolsa->sum('valor') ?? 0);

            if (($totalDespesasBolsa + $valor) > (float) $bolsa->valor_alocado) {
                return $this->error(
                    'Não é permitido exceder o valor alocado da bolsa.',
                    400,
                    ['valor' => ['O valor da despesa excede o valor alocado da bolsa.']]
                );
            }
        }

        if (!$familia->permitir_exceder_orcamento) {
            /** @var Bolsa[] $bolsas */
            $bolsas = $orcamento->getBolsas()->all();
            $totalDespesasOrcamento = 0.0;
            foreach ($bolsas as $b) {
                $queryDespesas = $b->getDespesas()->andWhere(['deleted_at' => null]);
                if ($excludeDespesaId !== null) {
                    $queryDespesas->andWhere(['<>', 'id', $excludeDespesaId]);
                }
                $totalDespesasOrcamento += (float) ($queryDespesas->sum('valor') ?? 0);
            }

            if (($totalDespesasOrcamento + $valor) > $orcamento->getTotalRendimentos()) {
                return $this->error(
                    'Não é permitido exceder o valor total do orçamento.',
                    400,
                    ['valor' => ['O valor da despesa excede o valor total do orçamento.']]
                );
            }
        }

        return null;
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>/despesas
     *
     * Método: GET
     *
     * Retorna todas as despesas de uma bolsa específica de uma família.
     */
    public function actionView($familiaId, $orcamentoId, $bolsaId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('Acesso negado. O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        if (!is_numeric($bolsaId) || (int) $bolsaId <= 0) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        $bolsa = Bolsa::findOne([
            'id' => (int) $bolsaId,
            'id_orcamento' => $orcamento->id,
            'deleted_at' => null,
        ]);

        if ($bolsa === null) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        if (!$this->userCanAccessBolsa($bolsa)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para aceder a esta bolsa.', 403);
        }

        $despesas = $bolsa->getDespesas()->andWhere(['deleted_at' => null])->all();

        return $this->success($despesas, 'Despesas obtidas com sucesso.', 200);
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>/despesas
     *
     * Método: POST
     *
     * Cria uma nova despesa para uma bolsa específica de uma família.
     *
     * Body: {"nome": "", "valor": x}
     */
    public function actionCreate($familiaId, $orcamentoId, $bolsaId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('Acesso negado. O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        if (!is_numeric($bolsaId) || (int) $bolsaId <= 0) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        $bolsa = Bolsa::findOne([
            'id' => (int) $bolsaId,
            'id_orcamento' => $orcamento->id,
            'deleted_at' => null,
        ]);

        if ($bolsa === null) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        if (!$this->userCanAccessBolsa($bolsa)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para aceder a esta bolsa.', 403);
        }

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        $now = time();
        $despesa = new Despesa();
        $despesa->id_bolsa = $bolsa->id;
        $despesa->id_criador = $this->user->id;
        $despesa->nome = $bodyParams['nome'] ?? null;
        $despesa->valor = $bodyParams['valor'] ?? null;
        $despesa->created_at = $now;
        $despesa->updated_at = $now;

        if ($despesa->hasAttribute('mensal')) {
            $mensal = 0;
            if (array_key_exists('mensal', $bodyParams) && $bodyParams['mensal'] !== null) {
                $normalized = $this->normalizeMensal($bodyParams['mensal']);
                if ($normalized === null) {
                    return $this->error('Erro ao criar a despesa.', 422, [
                        'mensal' => ['O campo mensal deve ser booleano (0 ou 1).'],
                    ]);
                }
                $mensal = $normalized;
            }
            $despesa->setAttribute('mensal', $mensal);
        }

        if (!$despesa->validate()) {
            return $this->error('Erro ao criar a despesa.', 422, $despesa->getErrors());
        }

        if ((float) $despesa->valor <= 0) {
            return $this->error('Erro ao criar a despesa.', 422, [
                'valor' => ['O valor da despesa deve ser maior que zero.'],
            ]);
        }

        $limitError = $this->validateLimits($orcamento, $bolsa, (float) $despesa->valor);
        if ($limitError !== null) {
            return $limitError;
        }

        if (!$despesa->save(false)) {
            return $this->error('Erro ao criar a despesa.', 500, $despesa->getErrors() ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao", "familia/{$familiaId}/bolsa/{$bolsa->id}"],
            'despesa',
            'created',
            $despesa->id,
            $familiaId,
            $orcamento->id,
            $bolsa->id
        );

        return $this->success($despesa, 'Despesa criada com sucesso.', 201);
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>/despesas/<despesaId>
     *
     * Método: PUT
     *
     * Atualiza uma despesa existente.
     *
     * Body: {"nome": "", "valor": x}
     */
    public function actionUpdate($familiaId, $orcamentoId, $bolsaId, $despesaId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('Acesso negado. O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        if (!is_numeric($bolsaId) || (int) $bolsaId <= 0) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        $bolsa = Bolsa::findOne([
            'id' => (int) $bolsaId,
            'id_orcamento' => $orcamento->id,
            'deleted_at' => null,
        ]);

        if ($bolsa === null) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        if (!$this->userCanAccessBolsa($bolsa)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para aceder a esta bolsa.', 403);
        }

        if (!is_numeric($despesaId) || (int) $despesaId <= 0) {
            return $this->error('Não existe uma despesa com este ID para esta bolsa.', 404);
        }

        $despesa = Despesa::findOne([
            'id' => (int) $despesaId,
            'id_bolsa' => $bolsa->id,
            'deleted_at' => null,
        ]);

        if ($despesa === null) {
            return $this->error('Não existe uma despesa com este ID para esta bolsa.', 404);
        }

        if (!$this->userCanManageDespesa($despesa)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para editar esta despesa.', 403);
        }

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        if ($despesa->hasAttribute('mensal') && array_key_exists('mensal', $bodyParams)) {
            $normalized = $this->normalizeMensal($bodyParams['mensal']);
            if ($normalized === null) {
                return $this->error('Erro ao atualizar a despesa.', 422, [
                    'mensal' => ['O campo mensal deve ser booleano (0 ou 1).'],
                ]);
            }
            $despesa->setAttribute('mensal', $normalized);
        }

        $despesa->nome = $bodyParams['nome'] ?? null;
        $despesa->valor = $bodyParams['valor'] ?? null;
        $despesa->updated_at = time();

        if (!$despesa->validate()) {
            return $this->error('Erro ao atualizar a despesa.', 422, $despesa->getErrors());
        }

        if ((float) $despesa->valor <= 0) {
            return $this->error('Erro ao atualizar a despesa.', 422, [
                'valor' => ['O valor da despesa deve ser maior que zero.'],
            ]);
        }

        $limitError = $this->validateLimits($orcamento, $bolsa, (float) $despesa->valor, $despesa->id);
        if ($limitError !== null) {
            return $limitError;
        }

        if (!$despesa->save(false)) {
            return $this->error('Erro ao atualizar a despesa.', 500, $despesa->getErrors() ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao", "familia/{$familiaId}/bolsa/{$bolsa->id}"],
            'despesa',
            'updated',
            $despesa->id,
            $familiaId,
            $orcamento->id,
            $bolsa->id
        );

        return $this->success($despesa, 'Despesa atualizada com sucesso.', 200);
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>/despesas/<despesaId>
     *
     * Método: PATCH
     *
     * Atualiza parcialmente uma despesa existente.
     */
    public function actionPatch($familiaId, $orcamentoId, $bolsaId, $despesaId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('Acesso negado. O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        if (!is_numeric($bolsaId) || (int) $bolsaId <= 0) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        $bolsa = Bolsa::findOne([
            'id' => (int) $bolsaId,
            'id_orcamento' => $orcamento->id,
            'deleted_at' => null,
        ]);

        if ($bolsa === null) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        if (!$this->userCanAccessBolsa($bolsa)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para aceder a esta bolsa.', 403);
        }

        if (!is_numeric($despesaId) || (int) $despesaId <= 0) {
            return $this->error('Não existe uma despesa com este ID para esta bolsa.', 404);
        }

        $despesa = Despesa::findOne([
            'id' => (int) $despesaId,
            'id_bolsa' => $bolsa->id,
            'deleted_at' => null,
        ]);

        if ($despesa === null) {
            return $this->error('Não existe uma despesa com este ID para esta bolsa.', 404);
        }

        if (!$this->userCanManageDespesa($despesa)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para editar esta despesa.', 403);
        }

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        if (array_key_exists('nome', $bodyParams)) {
            $despesa->nome = $bodyParams['nome'];
        }
        if (array_key_exists('valor', $bodyParams)) {
            $despesa->valor = $bodyParams['valor'];
        }
        if ($despesa->hasAttribute('mensal') && array_key_exists('mensal', $bodyParams)) {
            $normalized = $this->normalizeMensal($bodyParams['mensal']);
            if ($normalized === null) {
                return $this->error('Erro ao atualizar a despesa.', 422, [
                    'mensal' => ['O campo mensal deve ser booleano (0 ou 1).'],
                ]);
            }
            $despesa->setAttribute('mensal', $normalized);
        }

        $despesa->updated_at = time();

        if (!$despesa->validate()) {
            return $this->error('Erro ao atualizar a despesa.', 422, $despesa->getErrors());
        }

        if ((float) $despesa->valor <= 0) {
            return $this->error('Erro ao atualizar a despesa.', 422, [
                'valor' => ['O valor da despesa deve ser maior que zero.'],
            ]);
        }

        $limitError = $this->validateLimits($orcamento, $bolsa, (float) $despesa->valor, $despesa->id);
        if ($limitError !== null) {
            return $limitError;
        }

        if (!$despesa->save(false)) {
            return $this->error('Erro ao atualizar a despesa.', 500, $despesa->getErrors() ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao", "familia/{$familiaId}/bolsa/{$bolsa->id}"],
            'despesa',
            'updated',
            $despesa->id,
            $familiaId,
            $orcamento->id,
            $bolsa->id
        );

        return $this->success($despesa, 'Despesa atualizada com sucesso.', 200);
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>/despesas/<despesaId>
     *
     * Método: DELETE
     *
     * Remove (soft delete) uma despesa existente.
     */
    public function actionDelete($familiaId, $orcamentoId, $bolsaId, $despesaId)
    {
        if (!is_numeric($familiaId) || (int) $familiaId <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $familiaId;

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('Acesso negado. O utilizador não é membro desta família.', 403);
        }

        if (!is_numeric($orcamentoId) || (int) $orcamentoId <= 0) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId((int) $orcamentoId, $familiaId);
        if ($orcamento === null) {
            return $this->error('Não existe um orçamento com este ID para esta família.', 404);
        }

        if (!is_numeric($bolsaId) || (int) $bolsaId <= 0) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        $bolsa = Bolsa::findOne([
            'id' => (int) $bolsaId,
            'id_orcamento' => $orcamento->id,
            'deleted_at' => null,
        ]);

        if ($bolsa === null) {
            return $this->error('Não existe uma bolsa com este ID para este orçamento.', 404);
        }

        if (!$this->userCanAccessBolsa($bolsa)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para aceder a esta bolsa.', 403);
        }

        if (!is_numeric($despesaId) || (int) $despesaId <= 0) {
            return $this->error('Não existe uma despesa com este ID para esta bolsa.', 404);
        }

        $despesa = Despesa::findOne([
            'id' => (int) $despesaId,
            'id_bolsa' => $bolsa->id,
            'deleted_at' => null,
        ]);

        if ($despesa === null) {
            return $this->error('Não existe uma despesa com este ID para esta bolsa.', 404);
        }

        if (!$this->userCanManageDespesa($despesa)) {
            return $this->error('Acesso negado. O utilizador não tem permissão para remover esta despesa.', 403);
        }

        $now = time();
        $despesa->deleted_at = $now;
        $despesa->updated_at = $now;

        if ($despesa->save(false)) {
            $this->publishMqttEvent(
                ["familia/{$familiaId}/gestao", "familia/{$familiaId}/bolsa/{$bolsa->id}"],
                'despesa',
                'deleted',
                $despesa->id,
                $familiaId,
                $orcamento->id,
                $bolsa->id
            );

            return $this->success(null, 'Despesa removida com sucesso.', 200);
        }

        return $this->error('Ocorreu um erro ao tentar remover a despesa.', 500);
    }
}
