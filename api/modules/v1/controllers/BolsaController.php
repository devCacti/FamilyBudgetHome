<?php

namespace api\modules\v1\controllers;

use common\models\MembroFamilia;
use common\models\Familia;
use common\models\Bolsa;
use common\models\Orcamento;
use common\components\Role;

class BolsaController extends BaseApiController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = $this->bearerAuthBehavior();
        $behaviors['access'] = $this->roleAccessBehavior([
            $this->roleAccessRule(
                ['view', 'view-bolsa', 'create', 'update', 'patch', 'delete'],
                [Role::Leader, Role::Owner]
            ),
            $this->roleAccessRule(
                ['view', 'view-bolsa'],
                [Role::Member]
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
        $verbs['view-bolsa'] = ['GET'];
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
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas
     *
     * Método: GET
     *
     * Retorna todas as bolsas de um orçamento específico de uma família.
     */
    public function actionView($familiaId, $orcamentoId)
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

        $role = Role::get($this->user->id);
        /** @var Bolsa[] $todasBolsas */
        $todasBolsas = $orcamento->getBolsas()->all();

        if ($role === Role::Leader || $role === Role::Owner) {
            $bolsas = $todasBolsas;
        } else {
            $bolsas = array_values(array_filter(
                $todasBolsas,
                function (Bolsa $bolsa) {
                    return $bolsa->getUsers()->andWhere(['id' => $this->user->id])->exists();
                }
            ));
        }

        return $this->success($bolsas, 'Bolsas recuperadas com sucesso.', 200);
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>
     *
     * Método: GET
     *
     * Retorna uma bolsa específica de um orçamento de uma família.
     */
    public function actionViewBolsa($familiaId, $orcamentoId, $bolsaId)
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

        $userRole = Role::get($this->user->id);

        if ($userRole !== Role::Leader && $userRole !== Role::Owner) {
            $isUserAssociated = $bolsa->getUsers()
                ->andWhere(['id' => $this->user->id])
                ->exists();

            if (!$isUserAssociated) {
                return $this->error('Acesso negado. O utilizador não tem permissão para aceder a esta bolsa.', 403);
            }
        }

        return $this->success($bolsa, 'Bolsa recuperada com sucesso.', 200);
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas
     *
     * Método: POST
     *
     * Cria uma nova bolsa para um orçamento específico de uma família.
     *
     * Body: {"nome": "", "valor_alocado": x, "mensal": bool}
     */
    public function actionCreate($familiaId, $orcamentoId)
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

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        $mensal = 1;
        if (array_key_exists('mensal', $bodyParams) && $bodyParams['mensal'] !== null) {
            $normalized = $this->normalizeMensal($bodyParams['mensal']);
            if ($normalized === null) {
                return $this->error('Erro ao criar a bolsa.', 422, [
                    'mensal' => ['O campo mensal deve ser booleano (0 ou 1).'],
                ]);
            }
            $mensal = $normalized;
        }

        $now = time();
        $bolsa = new Bolsa();
        $bolsa->id_orcamento = $orcamento->id;
        $bolsa->nome = $bodyParams['nome'] ?? null;
        $bolsa->valor_alocado = $bodyParams['valor_alocado'] ?? null;
        $bolsa->mensal = $mensal;
        $bolsa->created_at = $now;
        $bolsa->updated_at = $now;

        if (!$bolsa->validate()) {
            return $this->error('Erro ao criar a bolsa.', 422, $bolsa->errors);
        }

        if ((float) $bolsa->valor_alocado <= 0) {
            return $this->error('Erro ao criar a bolsa.', 422, [
                'valor_alocado' => ['O valor alocado deve ser maior que zero.'],
            ]);
        }

        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if ($familia !== null && !$familia->permitir_exceder_orcamento) {
            $totalValorBolsas = (float) ($orcamento->getBolsas()->sum('valor_alocado') ?? 0);

            if (($totalValorBolsas + (float) $bolsa->valor_alocado) > $orcamento->getTotalRendimentos()) {
                return $this->error(
                    'O valor alocado para esta bolsa excede o orçamento disponível.',
                    400,
                    ['valor_alocado' => ['O valor alocado excede o orçamento disponível.']]
                );
            }
        }

        if (!$bolsa->save(false)) {
            return $this->error('Erro ao criar a bolsa.', 500, $bolsa->errors ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao"],
            'bolsa',
            'created',
            $bolsa->id,
            $familiaId,
            $orcamento->id,
            $bolsa->id
        );

        return $this->success($bolsa, 'Bolsa criada com sucesso.', 201);
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>
     *
     * Método: PUT
     *
     * Atualiza uma bolsa existente.
     */
    public function actionUpdate($familiaId, $orcamentoId, $bolsaId)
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

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        if (array_key_exists('mensal', $bodyParams)) {
            $normalized = $this->normalizeMensal($bodyParams['mensal']);
            if ($normalized === null) {
                return $this->error('Erro ao atualizar a bolsa.', 422, [
                    'mensal' => ['O campo mensal deve ser booleano (0 ou 1).'],
                ]);
            }
            $bolsa->mensal = $normalized;
        }

        $bolsa->nome = $bodyParams['nome'] ?? null;
        $bolsa->valor_alocado = $bodyParams['valor_alocado'] ?? null;
        $bolsa->updated_at = time();

        if (!$bolsa->validate()) {
            return $this->error('Erro ao atualizar a bolsa.', 422, $bolsa->errors);
        }

        if ((float) $bolsa->valor_alocado <= 0) {
            return $this->error('Erro ao atualizar a bolsa.', 422, [
                'valor_alocado' => ['O valor alocado deve ser maior que zero.'],
            ]);
        }

        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if ($familia !== null && !$familia->permitir_exceder_orcamento) {
            $totalValorBolsas = (float) ($orcamento->getBolsas()
                ->andWhere(['<>', 'id', $bolsa->id])
                ->sum('valor_alocado') ?? 0);

            if (($totalValorBolsas + (float) $bolsa->valor_alocado) > $orcamento->getTotalRendimentos()) {
                return $this->error(
                    'O valor alocado para esta bolsa excede o orçamento disponível.',
                    400,
                    ['valor_alocado' => ['O valor alocado excede o orçamento disponível.']]
                );
            }
        }

        if (!$bolsa->save(false)) {
            return $this->error('Erro ao atualizar a bolsa.', 500, $bolsa->errors ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao", "familia/{$familiaId}/bolsa/{$bolsa->id}"],
            'bolsa',
            'updated',
            $bolsa->id,
            $familiaId,
            $orcamento->id,
            $bolsa->id
        );

        return $this->success($bolsa, 'Bolsa atualizada com sucesso.', 200);
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>
     *
     * Método: PATCH
     *
     * Atualiza parcialmente uma bolsa existente.
     */
    public function actionPatch($familiaId, $orcamentoId, $bolsaId)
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

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        if (array_key_exists('nome', $bodyParams)) {
            $bolsa->nome = $bodyParams['nome'];
        }
        if (array_key_exists('valor_alocado', $bodyParams)) {
            $bolsa->valor_alocado = $bodyParams['valor_alocado'];
        }
        if (array_key_exists('mensal', $bodyParams)) {
            $normalized = $this->normalizeMensal($bodyParams['mensal']);
            if ($normalized === null) {
                return $this->error('Erro ao atualizar a bolsa.', 422, [
                    'mensal' => ['O campo mensal deve ser booleano (0 ou 1).'],
                ]);
            }
            $bolsa->mensal = $normalized;
        }

        $bolsa->updated_at = time();

        if (!$bolsa->validate()) {
            return $this->error('Erro ao atualizar a bolsa.', 422, $bolsa->errors);
        }

        if ((float) $bolsa->valor_alocado <= 0) {
            return $this->error('Erro ao atualizar a bolsa.', 422, [
                'valor_alocado' => ['O valor alocado deve ser maior que zero.'],
            ]);
        }

        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if ($familia !== null && !$familia->permitir_exceder_orcamento) {
            $totalValorBolsas = (float) ($orcamento->getBolsas()
                ->andWhere(['<>', 'id', $bolsa->id])
                ->sum('valor_alocado') ?? 0);

            if (($totalValorBolsas + (float) $bolsa->valor_alocado) > $orcamento->getTotalRendimentos()) {
                return $this->error(
                    'O valor alocado para esta bolsa excede o orçamento disponível.',
                    400,
                    ['valor_alocado' => ['O valor alocado excede o orçamento disponível.']]
                );
            }
        }

        if (!$bolsa->save(false)) {
            return $this->error('Erro ao atualizar a bolsa.', 500, $bolsa->errors ?: null);
        }

        $this->publishMqttEvent(
            ["familia/{$familiaId}/gestao", "familia/{$familiaId}/bolsa/{$bolsa->id}"],
            'bolsa',
            'updated',
            $bolsa->id,
            $familiaId,
            $orcamento->id,
            $bolsa->id
        );

        return $this->success($bolsa, 'Bolsa atualizada com sucesso.', 200);
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>
     *
     * Método: DELETE
     *
     * Remove (soft delete) uma bolsa existente.
     */
    public function actionDelete($familiaId, $orcamentoId, $bolsaId)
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

        $now = time();
        $bolsa->deleted_at = $now;
        $bolsa->updated_at = $now;

        if ($bolsa->save(false)) {
            $this->publishMqttEvent(
                ["familia/{$familiaId}/gestao", "familia/{$familiaId}/bolsa/{$bolsa->id}"],
                'bolsa',
                'deleted',
                $bolsa->id,
                $familiaId,
                $orcamento->id,
                $bolsa->id
            );

            return $this->success(null, 'Bolsa removida com sucesso.', 200);
        }

        return $this->error('Ocorreu um erro ao tentar remover a bolsa.', 500);
    }
}
