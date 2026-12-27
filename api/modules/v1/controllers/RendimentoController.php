<?php

namespace api\modules\v1\controllers;

use common\models\User;
use common\models\MembroFamilia;
use common\models\Orcamento;
use common\models\Rendimento;
use yii\rest\Controller;
use api\modules\v1\components\BearerAuth;

class RendimentoController extends Controller {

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
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => "O utilizador não é membro desta família.",
                'status' => 'error',
                'errors' => [
                    'user' => 'O utilizador não é membro desta família.'
                ]
            ];
        }

        // Obter o orçamento pelo ID
        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);
        if (!$orcamento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Orçamento não encontrado para a família especificada.",
                'status' => 'error',
                'errors' => [
                    'orcamento' => 'Orçamento não encontrado para a família especificada.'
                ]
            ];
        }

        $rendimentos = $orcamento->getRendimentos()->all();

        if (empty($rendimentos)) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Nenhum rendimento encontrado para este orçamento.",
                'status' => 'error',
                'errors' => [
                    'rendimentos' => 'Nenhum rendimento encontrado para este orçamento.'
                ]
            ];
        }

        // Lógica para visualizar os rendimentos do orçamento específico da família com o ID fornecido
        return [
            'message' => "Rendimentos do orçamento da família encontrados com sucesso",
            'status' => 'success',
            'rendimentos' => $rendimentos
        ];
    }

    // GET v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    public function actionViewRendimento($familiaId, $orcamentoId, $rendimentoId)
    {
        // Caso o utilizador não faça parte da família, retornar um erro 403 Forbidden
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => "O utilizador não é membro desta família.",
                'status' => 'error',
                'errors' => [
                    'user' => 'O utilizador não é membro desta família.'
                ]
            ];
        }

        // Obter o orçamento pelo ID
        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);
        if (!$orcamento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Orçamento não encontrado para a família especificada.",
                'status' => 'error',
                'errors' => [
                    'orcamento' => 'Orçamento não encontrado para a família especificada.'
                ]
            ];
        }

        $rendimento = $orcamento->getRendimentos()->where(['id' => $rendimentoId])->one();

        if (!$rendimento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Rendimento não encontrado para este orçamento.",
                'status' => 'error',
                'errors' => [
                    'rendimento' => 'Rendimento não encontrado para este orçamento.'
                ]
            ];
        }

        // Lógica para visualizar um rendimento específico do orçamento da família com o ID fornecido
        return [
            'message' => "Rendimento do orçamento da família encontrado com sucesso",
            'status' => 'success',
            'rendimento' => $rendimento
        ];
    }

    // POST v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos
    // Body: { "nome": "Salário", "valor": 2000.00 }
    public function actionCreate($familiaId, $orcamentoId)
    {
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => "O utilizador não é membro desta família.",
                'status' => 'error',
                'errors' => [
                    'user' => 'O utilizador não é membro desta família.'
                ]
            ];
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);

        if (!$orcamento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Orçamento não encontrado para a família especificada.",
                'status' => 'error',
                'errors' => [
                    'orcamento' => 'Orçamento não encontrado para a família especificada.'
                ]
            ];
        }

        $rendimento = new Rendimento();
        $rendimento->id_orcamento = $orcamento->id;
        $rendimento->nome = $this->request->post('nome');
        $rendimento->valor = $this->request->post('valor');
        
        if (!$rendimento->save()) {
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => "Erro ao criar o rendimento.",
                'status' => 'error',
                'errors' => $rendimento->getErrors()
            ];
        }

        return [
            'message' => "Rendimento criado com sucesso.",
            'status' => 'success',
            'rendimento' => $rendimento
        ];
    }

    // PUT v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    // Body: { "nome": "Novo Salário", "valor": 2500.00, "mensal": true }
    public function actionUpdate($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => "O utilizador não é membro desta família.",
                'status' => 'error',
                'errors' => [
                    'user' => 'O utilizador não é membro desta família.'
                ]
            ];
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);

        if (!$orcamento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Orçamento não encontrado para a família especificada.",
                'status' => 'error',
                'errors' => [
                    'orcamento' => 'Orçamento não encontrado para a família especificada.'
                ]
            ];
        }

        $rendimento = $orcamento->getRendimentos()->where(['id' => $rendimentoId])->one();

        if (!$rendimento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Rendimento não encontrado para este orçamento.",
                'status' => 'error',
                'errors' => [
                    'rendimento' => 'Rendimento não encontrado para este orçamento.'
                ]
            ];
        }

        $rendimento->nome = $this->request->post('nome', $rendimento->nome);
        $rendimento->valor = $this->request->post('valor', $rendimento->valor);
        $rendimento->mensal = $this->request->post('mensal', $rendimento->mensal);

        if (!$rendimento->save()) {
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => "Erro ao atualizar o rendimento.",
                'status' => 'error',
                'errors' => $rendimento->getErrors()
            ];
        }

        return [
            'message' => "Rendimento atualizado com sucesso.",
            'status' => 'success',
            'rendimento' => $rendimento
        ];
    }

    // PATCH v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    // Body: { "nome": "Salário Parcial" }
    // Body: { "valor": 1500.00 }
    // Body: { "mensal": true }
    // Body: { "nome": "Salário Parcial", "valor": 1500.00, "mensal": true }
    public function actionPatch($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => "O utilizador não é membro desta família.",
                'status' => 'error',
                'errors' => [
                    'user' => 'O utilizador não é membro desta família.'
                ]
            ];
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);

        if (!$orcamento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Orçamento não encontrado para a família especificada.",
                'status' => 'error',
                'errors' => [
                    'orcamento' => 'Orçamento não encontrado para a família especificada.'
                ]
            ];
        }

        $rendimento = $orcamento->getRendimentos()->where(['id' => $rendimentoId])->one();

        if (!$rendimento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Rendimento não encontrado para este orçamento.",
                'status' => 'error',
                'errors' => [
                    'rendimento' => 'Rendimento não encontrado para este orçamento.'
                ]
            ];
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
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => "Erro ao atualizar o rendimento.",
                'status' => 'error',
                'errors' => $rendimento->getErrors()
            ];
        }

        return [
            'message' => "Rendimento atualizado com sucesso.",
            'status' => 'success',
            'rendimento' => $rendimento
        ];
    }

    // DELETE v1/familia/<familia-id>/orcamentos/<orcamento-id>/rendimentos/<rendimento-id>
    public function actionDelete($familiaId, $orcamentoId, $rendimentoId)
    {
        if (!MembroFamilia::isUserMemberOfFamily($this->user_id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => "O utilizador não é membro desta família.",
                'status' => 'error',
                'errors' => [
                    'user' => 'O utilizador não é membro desta família.'
                ]
            ];
        }

        $orcamento = Orcamento::getOrcamentoByIdAndFamilyId($orcamentoId, $familiaId);

        if (!$orcamento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Orçamento não encontrado para a família especificada.",
                'status' => 'error',
                'errors' => [
                    'orcamento' => 'Orçamento não encontrado para a família especificada.'
                ]
            ];
        }

        $rendimento = $orcamento->getRendimentos()->where(['id' => $rendimentoId])->one();

        if (!$rendimento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => "Rendimento não encontrado para este orçamento.",
                'status' => 'error',
                'errors' => [
                    'rendimento' => 'Rendimento não encontrado para este orçamento.'
                ]
            ];
        }

        // Marcar o rendimento como eliminado (soft delete)
        $rendimento->deleted_at = date('Y-m-d H:i:s');

        if (!$rendimento->save()) {
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => "Erro ao eliminar o rendimento.",
                'status' => 'error',
                'errors' => $rendimento->getErrors()
            ];
        }

        return [
            'message' => "Rendimento eliminado com sucesso.",
            'status' => 'success',
            'rendimento' => $rendimento
        ];
    }
    
}