<?php

namespace api\modules\v1\controllers;

use common\models\User;
use common\models\MembroFamilia;
use common\models\Familia;
use common\models\Orcamento;
use common\components\Role;
use yii\rest\Controller;
use api\modules\v1\components\BearerAuth;


class OrcamentoController extends Controller
{
    public ?User $user = null;

    public function behaviors() {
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
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => "O utilizador não é membro desta família.",
                'status' => 'error',
            ];
        }

        // Obter a família pelo ID
        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if (!$familia) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Família não encontrada.",
                'status' => 'error',
            ];
        }

        $orcamentos = $familia->getOrcamentos()->all();

        if (empty($orcamentos)) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Nenhum orçamento encontrado para esta família.",
                'status' => 'error',
            ];
        }

        // Lógica para visualizar o orçamento da família com o ID fornecido
        return [
            'message' => "Visualizando os orçamentos da família com ID: $familiaId",
            'orcamentos' => [
                'id',
                'id_familia',
                'mes',
                'ano',
                'created_at',
                'updated_at',
            ],
            'status' => 'success',
        ];
    }

    // GET v1/familia/<familia-id>/orcamentos/<orcamento-id>
    public function actionViewOrcamento($familiaId, $orcamentoId)
    {
        // Caso o utilizador não faça parte da família, retornar um erro 403 Forbidden
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {

            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => "O utilizador não é membro desta família.",
                'status' => 'error',
            ];
        }

        // Caso o orçamento não exista, retornar um erro 404 Not Found
        $orcamento = Orcamento::getOrcamentoById($orcamentoId);

        // Verificar se o orçamento pertence à família
        if (!$orcamento 
        || !Orcamento::isOrcamentoBelongsToFamily($orcamento, $familiaId) 
        || $orcamento->deleted_at !== null)
        {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Orçamento não encontrado.",
                'status' => 'error',
            ];
        }

        // Lógica para visualizar um orçamento específico da família com o ID fornecido
        return [
            'message' => "Orçamento da família encontrado com sucesso",
            'status' => 'success',
            'orcamento' => $orcamento,
        ];
    }

    // POST v1/familia/<familia-id>/orcamentos
    public function actionCreate($familiaId)
    {
        // Caso o utilizador não faça parte da família, retornar um erro 403 Forbidden
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => "O utilizador não é membro desta família.",
                'status' => 'error',
            ];
        }

        // Obter a família pelo ID
        // A verificação de ser membro da família já foi feita em cima
        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if (!$familia) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Família não encontrada.",
                'status' => 'error',
            ];
        }

        $thisMonth = (int) date('n'); // Mês atual
        $thisYear = (int) date('Y'); // Ano atual

        // Verificar se já existe um orçamento para o mês e ano atual
        if (Orcamento::isThisMonthYearExists($familiaId, $thisMonth, $thisYear)) {
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => "Já existe um orçamento para este mês e ano.",
                'status' => 'error',
            ];
        }

        // Criar um novo orçamento para a família
        $orcamento = Orcamento::createOrcamento($familiaId, $thisMonth, $thisYear);

        if (!$orcamento->save()) {
            $this->response->statusCode = 500; // Internal Server Error
            return [
                'message' => "Erro ao criar o orçamento. O orçamento não foi guardado.",
                'status' => 'error',
                'errors' => $orcamento->errors,
            ];
        }

        // Lógica para criar um novo orçamento para a família com o ID fornecido
        return [
            'message' => "Novo orçamento para a família com ID: $familiaId foi criado com sucesso.",
            'status' => 'success',
            'orcamento' => $orcamento,
        ];
    }
}