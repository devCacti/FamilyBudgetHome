<?php

namespace api\modules\v1\controllers;

use common\models\MembroFamilia;
use common\models\Familia;
use common\models\Orcamento;
use common\components\Role;
use api\modules\v1\components\BearerAuth;

class OrcamentoController extends BaseApiController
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
                    'actions' => ['view', 'view-orcamento', 'create'],
                    'allow' => true,
                    'roles' => [Role::Leader, Role::Owner], // Só pode aceder a estas ações se estiver autenticado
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
        $verbs['view-orcamento'] = ['GET'];
        $verbs['create'] = ['POST'];
        return $verbs;
    }

    // GET v1/familia/<familia-id>/orcamentos
    public function actionView($familiaId)
    {
        // Caso o utilizador não faça parte da família, retornar um erro 403 Forbidden
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        // Obter a família pelo ID
        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if (!$familia) {
            return $this->error('Família não encontrada.', 404);
        }

        $orcamentos = $familia->getOrcamentos()->all();

        if (empty($orcamentos)) {
            return $this->error('Nenhum orçamento encontrado para esta família.', 404);
        }

        // Lógica para visualizar o orçamento da família com o ID fornecido
        return $this->success([
            'id',
            'id_familia',
            'mes',
            'ano',
            'created_at',
            'updated_at',
        ], "Orçamentos da família com ID $familiaId obtidos com sucesso.", 200);
    }

    // GET v1/familia/<familia-id>/orcamentos/<orcamento-id>
    public function actionViewOrcamento($familiaId, $orcamentoId)
    {
        // Caso o utilizador não faça parte da família, retornar um erro 403 Forbidden
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        // Caso o orçamento não exista, retornar um erro 404 Not Found
        $orcamento = Orcamento::getOrcamentoById($orcamentoId);

        // Verificar se o orçamento pertence à família
        if (
            !$orcamento
            || !Orcamento::isOrcamentoBelongsToFamily($orcamento, $familiaId)
            || $orcamento->deleted_at !== null
        ) {
            return $this->error('Orçamento não encontrado.', 404);
        }

        // Lógica para visualizar um orçamento específico da família com o ID fornecido
        return $this->success($orcamento, 'Orçamento da família encontrado com sucesso.', 200);
    }

    // POST v1/familia/<familia-id>/orcamentos
    public function actionCreate($familiaId)
    {
        // Caso o utilizador não faça parte da família, retornar um erro 403 Forbidden
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            return $this->error('O utilizador não é membro desta família.', 403);
        }

        // Obter a família pelo ID
        // A verificação de ser membro da família já foi feita em cima
        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if (!$familia) {
            return $this->error('Família não encontrada.', 404);
        }

        $thisMonth = (int) date('n'); // Mês atual
        $thisYear = (int) date('Y'); // Ano atual

        // Verificar se já existe um orçamento para o mês e ano atual
        if (Orcamento::isThisMonthYearExists($familiaId, $thisMonth, $thisYear)) {
            return $this->error('Já existe um orçamento para este mês e ano.', 400);
        }

        // Criar um novo orçamento para a família
        $orcamento = Orcamento::createOrcamento($familiaId, $thisMonth, $thisYear);

        if (!$orcamento->save()) {
            return $this->error('Erro ao criar o orçamento. O orçamento não foi guardado.', 500, $orcamento->errors);
        }

        // Lógica para criar um novo orçamento para a família com o ID fornecido
        return $this->success($orcamento, "Novo orçamento para a família com ID $familiaId criado com sucesso.", 201);
    }
}
