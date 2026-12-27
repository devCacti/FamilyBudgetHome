<?php

namespace api\modules\v1\controllers;

use Yii;
use yii\rest\Controller;

use common\models\User;
use common\models\MembroFamilia;
use common\models\Bolsa;
use common\models\Orcamento;
use common\components\FamiliaRole;
use api\modules\v1\components\BearerAuth;


class BolsaController extends Controller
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
                    'actions' => ['view', 'create', 'update', 'delete'],
                    'allow' => true,
                    'roles' => ['lider'], // Só pode aceder a estas ações se estiver autenticado
                ],
            ],
        ];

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
        $verbs['update'] = ['PUT', 'PATCH'];
        $verbs['delete'] = ['DELETE'];

        return $verbs;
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
        // Verificar se o utilizador autenticado é membro da família
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'Acesso negado. O utilizador não é membro desta família.',
                'status' => 'error',
            ];
        }

        // Declarar a variável $bolsas como um array vazio
        $bolsas = [];

        // Se o utilizador for líder da família, buscar todas as bolsas do orçamento
        if (FamiliaRole::get($this->user->id) === FamiliaRole::LEADER) {
            $bolsas = Bolsa::find()
                ->where(['id_orcamento' => $orcamentoId, 'deleted_at' => null])
                ->asArray()
                ->all();
        } else {
            // Se o utilizador não for líder, buscar apenas as bolsas associadas ao utilizador
            // Todo: Implementar a estrutura da BD e a lógica para associar bolsas a utilizadores
        }

        return [
            'message' => 'Bolsas recuperadas com sucesso.',
            'status' => 'success',
            'data' => $bolsas,
        ];
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas
     * 
     * Método: POST
     * 
     * Cria uma nova bolsa para um orçamento específico de uma família.
     * 
     * @param int $familiaId
     * @param int $orcamentoId
     * 
     * Body: {"nome": "", "valor_alocado": x, "acesso_global": bool}
     */
    public function actionCreate($familiaId, $orcamentoId)
    {
        // Verificar se o utilizador autenticado é membro da família
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'Acesso negado. O utilizador não é membro desta família.',
                'status' => 'error',
            ];
        }

        // Ver a role do utilizador na família
        $userRole = FamiliaRole::get($this->user->id);

        // Obter o formulário enviado pelo utilizador
        $bolsa = new Bolsa();
        $bolsa->load($this->request->bodyParams);

        return [
            'message' => 'Bolsa criada com sucesso.',
            'status' => 'success',
            'data' => $bolsa,
        ];
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>
     * 
     * Método: PUT
     * 
     * Atualiza uma bolsa existente.
     * 
     * @param int $familiaId
     * @param int $orcamentoId
     * @param int $bolsaId
     * 
     * Body: {"nome": "", "valor_alocado": x, "acesso_global": bool}
     */
    public function actionUpdate($familiaId, $orcamentoId, $bolsaId)
    {
        // Verificar se o utilizador autenticado é membro da família
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'Acesso negado. O utilizador não é membro desta família.',
                'status' => 'error',
            ];
        }

        // Verificar se o orçamemto e a bolsa pertencem à família
        $orcamento = Orcamento::findOne(['id' => $orcamentoId, 'deleted_at' => null]);
        if (!$orcamento || $orcamento->id_familia !== $familiaId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe um orçamento com este ID para esta família.',
                'status' => 'error',
            ];
        }

        // Verificar se a bolsa pertence ao orçamento
        $bolsa = Bolsa::findOne(['id' => $bolsaId, 'deleted_at' => null]);
        if (!$bolsa || $bolsa->id_orcamento !== $orcamentoId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe uma bolsa com este ID para este orçamento.',
                'status' => 'error',
            ];
        }

        // Ver a role do utilizador na família
        $userRole = FamiliaRole::get($this->user->id);

        // Todo: O utilizador pode editar qualquer bolsa se for líder, ou as que lhe foram atribuídas se for membro.


        // Atualizar os campos da bolsa com os dados enviados pelo utilizador
        $bolsa->load($this->request->bodyParams);

        return [
            'message' => 'Bolsa atualizada com sucesso.',
            'status' => 'success',
            'data' => $bolsa,
        ];
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>
     * 
     * Método: PATCH
     * 
     * Atualiza parcialmente uma bolsa existente.
     * 
     * @param int $familiaId
     * @param int $orcamentoId
     * @param int $bolsaId
     * 
     * Body: {"nome": ""}
     * Body: {"valor_alocado": x}
     * Body: {"acesso_global": bool} 
     */

    public function actionPatch($familiaId, $orcamentoId, $bolsaId)
    {
        // Verificar se o utilizador autenticado é membro da família
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'Acesso negado. O utilizador não é membro desta família.',
                'status' => 'error',
            ];
        }

        // Verificar se o orçamemto e a bolsa pertencem à família
        $orcamento = Orcamento::findOne(['id' => $orcamentoId, 'deleted_at' => null]);
        if (!$orcamento || $orcamento->id_familia !== $familiaId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe um orçamento com este ID para esta família.',
                'status' => 'error',
            ];
        }

        // Verificar se a bolsa pertence ao orçamento
        $bolsa = Bolsa::findOne(['id' => $bolsaId, 'deleted_at' => null]);
        if (!$bolsa || $bolsa->id_orcamento !== $orcamentoId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe uma bolsa com este ID para este orçamento.',
                'status' => 'error',
            ];
        }

        // Ver a role do utilizador na família
        $userRole = FamiliaRole::get($this->user->id);

        // Todo: O utilizador pode editar qualquer bolsa se for líder, ou as que lhe foram atribuídas se for membro.

        $nome = $this->request->bodyParams['nome'] ?? null;
        $valor_alocado = $this->request->bodyParams['valor_alocado'] ?? null;
        $acesso_global = $this->request->bodyParams['acesso_global'] ?? null;

        if ($nome !== null) {
            $bolsa->nome = $nome;
        }
        if ($valor_alocado !== null) {
            $bolsa->valor_alocado = $valor_alocado;
        }
        if ($acesso_global !== null) {
            $bolsa->acesso_global = $acesso_global;
        }

        return [
            'message' => 'Bolsa atualizada com sucesso.',
            'status' => 'success',
            'data' => $bolsa,
        ];
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>
     * 
     * Método: DELETE
     * 
     * Remove uma bolsa existente.
     * 
     * @param int $familiaId
     * @param int $orcamentoId
     * @param int $bolsaId
     */
    public function actionDelete($familiaId, $orcamentoId, $bolsaId)
    {
        // Verificar se o utilizador autenticado é membro da família
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'Acesso negado. O utilizador não é membro desta família.',
                'status' => 'error',
            ];
        }

        // Verificar se o orçamemto e a bolsa pertencem à família
        $orcamento = Orcamento::findOne(['id' => $orcamentoId, 'deleted_at' => null]);
        if (!$orcamento || $orcamento->id_familia !== $familiaId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe um orçamento com este ID para esta família.',
                'status' => 'error',
            ];
        }

        // Verificar se a bolsa pertence ao orçamento
        $bolsa = Bolsa::findOne(['id' => $bolsaId, 'deleted_at' => null]);
        if (!$bolsa || $bolsa->id_orcamento !== $orcamentoId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe uma bolsa com este ID para este orçamento.',
                'status' => 'error',
            ];
        }

        // Ver a role do utilizador na família
        $userRole = FamiliaRole::get($this->user->id);

        // Só Líderes podem remover bolsas
        if ($userRole !== FamiliaRole::LEADER) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'Acesso negado. Apenas líderes podem remover bolsas.',
                'status' => 'error',
            ];
        }

        if ($bolsa->delete()) {
            return [
                'message' => 'Bolsa removida com sucesso.',
                'status' => 'success',
            ];
        }

        $this->response->statusCode = 500; // Internal Server Error
        return [
            'message' => 'Ocorreu um erro ao tentar remover a bolsa.',
            'status' => 'error',
        ];
    } 
}