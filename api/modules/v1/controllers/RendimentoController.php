<?php

namespace api\modules\v1\controllers;

use common\models\MembroFamilia;
use common\models\Orcamento;
use common\models\Rendimento;
use api\modules\v1\components\BearerAuth;

class RendimentoController extends BaseApiController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        $behaviors['authenticator'] = [
            'class' => BearerAuth::class,
            'auth' => function ($identity) {
                $this->user = $identity; // Armazenar o utilizador autenticado na propriedade $user
            },
        ];

        $behaviors['access'] = [
            'class' => \yii\filters\AccessControl::class,
            'rules' => [
                [
                    'actions' => ['view', 'view-rendimento', 'create', 'update', 'patch', 'delete'],
                    'allow' => true,
                    'roles' => ['lider', 'member'], // Só pode aceder a estas ações se estiver autenticado
                ],
            ],
        ];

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
        // Configurar os métodos para só aceitarem X
        $verbs['view'] = ['GET'];
        $verbs['view-rendimento'] = ['GET'];
        $verbs['create'] = ['POST'];
        $verbs['update'] = ['PUT'];
        $verbs['patch'] = ['PATCH'];
        $verbs['delete'] = ['DELETE'];
        return $verbs;
    }

    // GET v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos
    public function actionView($familiaId, $orcamentoId)
    {
        // Caso o utilizador não faça parte da família, retornar um erro 403 Forbidden
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        // Obter o orçamento pelo ID
        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);
        if (!$orcamento) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $rendimentos = $orcamento->getRendimentos()->all();

        if (empty($rendimentos)) {
            return $this->error('Nenhum rendimento encontrado para este orçamento.', 404);
        }

        // Lógica para visualizar os rendimentos do orçamento específico da família com o ID fornecido
        return $this->success($rendimentos, 'Rendimentos do orçamento da família encontrados com sucesso.', 200);
    }

    // GET v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    public function actionViewRendimento($familiaId, $orcamentoId, $rendimentoId)
    {
        // Caso o utilizador não faça parte da família, retornar um erro 403 Forbidden
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        // Obter o orçamento pelo ID
        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);
        if (!$orcamento) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $rendimento = $orcamento->getRendimentos()->where(['id' => $rendimentoId])->one();

        if (!$rendimento) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        // Lógica para visualizar um rendimento específico do orçamento da família com o ID fornecido
        return $this->success($rendimento, 'Rendimento do orçamento da família encontrado com sucesso.', 200);
    }

    // POST v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos
    // Body: { "nome": "Salário", "valor": 2000.00 }
    public function actionCreate($familiaId, $orcamentoId)
    {
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);

        if (!$orcamento) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $rendimento = new Rendimento();
        $rendimento->id_orcamento = $orcamento->id;
        $rendimento->nome = $this->request->post('nome');
        $rendimento->valor = $this->request->post('valor');

        if (!$rendimento->save()) {
            return $this->error('Erro ao criar o rendimento.', 400, $rendimento->getErrors());
        }

        return $this->success($rendimento, 'Rendimento criado com sucesso.', 201);
    }

    // PUT v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    // Body: { "nome": "Novo Salário", "valor": 2500.00, "mensal": true }
    public function actionUpdate($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);

        if (!$orcamento) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $rendimento = $orcamento->getRendimentos()->where(['id' => $rendimentoId])->one();

        if (!$rendimento) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        $rendimento->nome = $this->request->post('nome', $rendimento->nome);
        $rendimento->valor = $this->request->post('valor', $rendimento->valor);
        $rendimento->mensal = $this->request->post('mensal', $rendimento->mensal);

        if (!$rendimento->save()) {
            return $this->error('Erro ao atualizar o rendimento.', 400, $rendimento->getErrors());
        }

        return $this->success($rendimento, 'Rendimento atualizado com sucesso.', 200);
    }

    // PATCH v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    // Body: { "nome": "Salário Parcial" }
    // Body: { "valor": 1500.00 }
    // Body: { "mensal": true }
    // Body: { "nome": "Salário Parcial", "valor": 1500.00, "mensal": true }
    public function actionPatch($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);

        if (!$orcamento) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $rendimento = $orcamento->getRendimentos()->where(['id' => $rendimentoId])->one();

        if (!$rendimento) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        // Atualizar apenas os campos fornecidos no corpo da requisição
        $nome = $this->request->post('nome');
        $valor = $this->request->post('valor');
        $mensal = $this->request->post('mensal');

        if ($nome !== null) {
            $rendimento->nome = $nome;
        }
        if ($valor !== null) {
            $rendimento->valor = $valor;
        }
        if ($mensal !== null) {
            $rendimento->mensal = $mensal;
        }

        if (!$rendimento->save()) {
            return $this->error('Erro ao atualizar o rendimento.', 400, $rendimento->getErrors());
        }

        return $this->success($rendimento, 'Rendimento atualizado com sucesso.', 200);
    }

    // DELETE v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    public function actionDelete($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);

        if (!$orcamento) {
            return $this->error('Orçamento não encontrado para a família especificada.', 404);
        }

        $rendimento = $orcamento->getRendimentos()->where(['id' => $rendimentoId])->one();

        if (!$rendimento) {
            return $this->error('Rendimento não encontrado para este orçamento.', 404);
        }

        // Marcar o rendimento como eliminado (soft delete)
        $rendimento->deleted_at = date('Y-m-d H:i:s');

        if (!$rendimento->save()) {
            return $this->error('Erro ao eliminar o rendimento.', 400, $rendimento->getErrors());
        }

        return $this->success($rendimento, 'Rendimento eliminado com sucesso.', 200);
    }
}
