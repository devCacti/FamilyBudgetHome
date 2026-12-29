<?php

namespace api\modules\v1\controllers;

use Yii;
use yii\rest\Controller;

use common\models\User;
use common\models\MembroFamilia;
use common\models\Despesa;
use common\models\Orcamento;
use common\models\Bolsa;
use common\components\Role;
use common\components\Table;
use api\modules\v1\components\BearerAuth;



class DespesaController extends Controller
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
                    'actions' => ['view'],
                    'allow' => true,
                    'roles' => ['member', 'leader', 'owner'], // Só pode aceder a estas ações se estiver autenticado
                ],
                [
                    'actions' => ['create', 'update', 'patch', 'delete'],
                    'allow' => true,
                    'roles' => ['leader'], // Só pode aceder a estas ações se estiver autenticado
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
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>/despesas
     * 
     * Método: GET
     * 
     * Retorna todas as bolsas de um orçamento específico de uma família.
     */
    public function actionView($familiaId, $orcamentoId, $bolsaId)
    {
        // Verificar se o utilizador autenticado tem permissão para ver bolsas
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'Acesso negado. O utilizador não é membro desta família.',
                'status' => 'error',
            ];
        }

        // Verificar se o orçamento pertence à família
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

        // Obter todas as despesas da bolsa
        $despesas = $bolsa->getDespesas()->where(['deleted_at' => null])->all();

        return [
            'message' => 'Despesas obtidas com sucesso.',
            'status' => 'success',
            'data' => $despesas,
        ];
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>/despesas
     * 
     * Método: POST
     * 
     * Cria uma nova despesa para um bolsa específico de uma família.
     * 
     * @param int $familiaId
     * @param int $orcamentoId
     * @param int $bolsaId
     * 
     * Body: {"nome": "", "valor": x, "mensal": bool}
     */
    public function actionCreate($familiaId, $orcamentoId, $bolsaId)
    {
        // Verificar se o utilizador autenticado é membro da família
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'Acesso negado. O utilizador não é membro desta família.',
                'status' => 'error',
            ];
        }

        // Verificar se o orçamento pertence à família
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

        // Obter os dados da despesa a ser criada a partir do corpo
        $nome = $this->request->bodyParams['nome'] ?? null;
        $valor = $this->request->bodyParams['valor'] ?? null;
        $mensal = $this->request->bodyParams['mensal'] ?? false;

        // Verificar se as configurações da família permitem a criação desta despesa
        //? Esta despesa pode causar o valor alocado da bolsa a ser ultrapassado, então é necessário verificar se a família permite isso.
        //? Caso permita exceder o valor alocado mas não o do orcamento
        $familia = $orcamento->familia;

        $permitirExcederOrcamento = $familia->permitir_exceder_orcamento;
        $permitirExcederBolsa = $familia->permitir_exceder_bolsa;

        if (!$permitirExcederBolsa) {
            $totalDespesas = $bolsa->getDespesas()->where(['deleted_at' => null])->sum('valor');
            if (($totalDespesas + $valor) > $bolsa->valor_alocado) {
                $this->response->statusCode = 400; // Bad Request
                return [
                    'message' => 'Não é permitido exceder o valor alocado da bolsa.',
                    'status' => 'error',
                    'errors' => [
                        'valor' => ['O valor da despesa excede o valor alocado da bolsa.'],
                    ],
                ];
            }
        }

        if (!$permitirExcederOrcamento) {
            $bolsas = $orcamento->getBolsas()->where(['deleted_at' => null])->all();
            $totalDespesasOrcamento = 0;
            foreach ($bolsas as $b) {
                $totalDespesasOrcamento += $b->getDespesas()->where(['deleted_at' => null])->sum('valor');
            }

            if (($totalDespesasOrcamento + $valor) > $orcamento->valor_total) {
                $this->response->statusCode = 400; // Bad Request
                return [
                    'message' => 'Não é permitido exceder o valor total do orçamento.',
                    'status' => 'error',
                    'errors' => [
                        'valor' => ['O valor da despesa excede o valor total do orçamento.'],
                    ],
                ];
            }
        }

        // Criar a nova Despesa
        $despesa = new Despesa();

        $despesa->id_bolsa = $bolsaId;
        $despesa->id_criador = $this->user->id;
        $despesa->nome = $nome;
        $despesa->valor = $valor;
        $despesa->mensal = $mensal;
        $despesa->created_at = time();
        $despesa->updated_at = time();

        if (!$despesa->save()) {
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => 'Erro ao criar a despesa.',
                'status' => 'error',
                'errors' => $despesa->getErrors(),
            ];
        }

        return [
            'message' => 'Despesa criada com sucesso.',
            'status' => 'success',
            'despesa' => $despesa,
        ];

    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>/despesas/<despesaId>
     * 
     * Método: PUT
     * 
     * Atualiza uma despesa existente.
     * 
     * @param int $familiaId
     * @param int $orcamentoId
     * @param int $bolsaId
     * @param int $despesaId
     * 
     * Body: {"nome": "", "valor": x, "mensal": bool}
     */
    public function actionUpdate($familiaId, $orcamentoId, $bolsaId, $despesaId)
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

        // Verificar se a despesa pertence à bolsa
        $despesa = Despesa::findOne(['id' => $despesaId, 'deleted_at' => null]);
        if (!$despesa || $despesa->id_bolsa !== $bolsaId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe uma despesa com este ID para esta bolsa.',
                'status' => 'error',
            ];
        }
        
        // Atualizar os campos da despesa com os dados enviados pelo utilizador
        $despesa->nome = $this->request->bodyParams['nome'] ?? $despesa->nome;
        $despesa->valor = $this->request->bodyParams['valor'] ?? $despesa->valor;
        $despesa->mensal = $this->request->bodyParams['mensal'] ?? $despesa->mensal;
        $despesa->updated_at = time();

        if (!$despesa->save(false)) {
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => 'Erro ao atualizar a despesa.',
                'status' => 'error',
                'errors' => $despesa->getErrors(),
            ];
        }

        return [
            'message' => 'Despesa atualizada com sucesso.',
            'status' => 'success',
            'despesa' => $despesa,
        ];
    }

    /**
     * Endpoint: /api/v1/familia/<familiaId>/orcamentos/<orcamentoId>/bolsas/<bolsaId>/despesas/<despesaId>
     * 
     * Método: PATCH
     * 
     * Atualiza parcialmente uma despesa existente.
     * 
     * @param int $familiaId
     * @param int $orcamentoId
     * @param int $bolsaId
     * @param int $despesaId
     * 
     * Body: {"nome": ""}
     * Body: {"valor": x}
     * Body: {"mensal": bool} 
     */

    public function actionPatch($familiaId, $orcamentoId, $bolsaId, $despesaId)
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
        // Verificar se a despesa pertence à bolsa
        $despesa = Despesa::findOne(['id' => $despesaId, 'deleted_at' => null]);
        if (!$despesa || $despesa->id_bolsa !== $bolsaId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe uma despesa com este ID para esta bolsa.',
                'status' => 'error',
            ];
        }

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
        $userRole = Role::get($this->user->id);

        // Só Líderes podem remover bolsas
        if ($userRole !== Role::Leader) {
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