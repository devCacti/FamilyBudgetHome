<?php

namespace api\modules\v1\controllers;

use Yii;
use yii\rest\Controller;

use common\models\User;
use common\models\MembroFamilia;
use common\models\Familia;
use common\models\Bolsa;
use common\models\Orcamento;
use common\components\Role;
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
                    'actions' => ['view', 'view-bolsa', 'create', 'update', 'delete'],
                    'allow' => true,
                    'roles' => [Role::Leader, Role::Owner], // Só pode aceder a estas ações se estiver autenticado
                ],
                [
                    'actions' => ['view', 'view-bolsa'],
                    'allow' => true,
                    'roles' => [Role::Member], // Só pode aceder a estas ações se estiver autenticado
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
        $verbs['view-bolsa'] = ['GET'];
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

        // Verificar se o orçamento pertence à família
        $orcamento = Orcamento::findOne(['id' => $orcamentoId, 'deleted_at' => null]);

        if (!$orcamento) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe um orçamento com este ID para esta família.',
                'status' => 'error',
            ];
        }

        // Declarar a variável $bolsas como um array vazio
        $bolsas = [];

        // Ver a role do utilizador na família
        $role = Role::get($this->user->id);

        // Se o utilizador for líder da família, buscar todas as bolsas do orçamento
        if ($role === Role::Leader || $role === Role::Owner) {
            $bolsas = Bolsa::find()
                ->where(['id_orcamento' => $orcamentoId, 'deleted_at' => null])
                ->asArray()
                ->all();
        } else {
            // Se o utilizador não for líder, buscar apenas as bolsas associadas ao utilizador
            $bolsas = $orcamento->getBolsas()->all();

            // Remover do array as bolsas que não estão associadas ao utilizador autenticado
            $bolsas = array_filter($bolsas, function ($bolsa) {
                return $bolsa->getUsers()->where(['id' => $this->user->id])->exists();
            });
        }

        return [
            'message' => 'Bolsas recuperadas com sucesso.',
            'status' => 'success',
            'bolsas' => $bolsas,
        ];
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
        // Verificar se o utilizador autenticado é membro da família
        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'Acesso negado. O utilizador não é membro desta família.',
                'status' => 'error',
            ];
        }

        // Buscar a bolsa pelo ID e verificar se pertence ao orçamento e à família
        $bolsa = Bolsa::findOne(['id' => $bolsaId, 'deleted_at' => null]);

        if (!$bolsa || $bolsa->id_orcamento !== $orcamentoId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe uma bolsa com este ID para este orçamento.',
                'status' => 'error',
            ];
        }

        // Verificar a role do utilizador na família
        $userRole = Role::get($this->user->id);

        // Se não for líder, verificar se a bolsa é de acesso global ou se está associada ao utilizador
        if ($userRole !== Role::Leader && $userRole !== Role::Owner && !$bolsa->acesso_global) {
            // Verificar se a bolsa está associada ao utilizador
            $isUserAssociated = $bolsa->getUsers()
                ->where(['id' => $this->user->id])
                ->exists();

            if (!$isUserAssociated) {
                $this->response->statusCode = 403; // Forbidden
                return [
                    'message' => 'Acesso negado. O utilizador não tem permissão para aceder a esta bolsa.',
                    'status' => 'error',
                    'errors' => [
                        'permission' => ['O utilizador não tem permissão para aceder a esta bolsa.'],
                    ],
                ];
            }
        }

        return [
            'message' => 'Bolsa recuperada com sucesso.',
            'status' => 'success',
            'bolsa' => $bolsa,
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

        // Verificar se o orçamento pertence à família
        $orcamento = Orcamento::findOne(['id' => $orcamentoId, 'deleted_at' => null]);
        if (!$orcamento || $orcamento->id_familia !== $familiaId) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Não existe um orçamento com este ID para esta família.',
                'status' => 'error',
            ];
        }

        // Obter o formulário enviado pelo utilizador
        $bolsa = new Bolsa();
        
        $bolsa->valor_alocado = $this->request->bodyParams['valor_alocado'] ?? null;
        $bolsa->nome = $this->request->bodyParams['nome'] ?? null;
        $bolsa->acesso_global = $this->request->bodyParams['acesso_global'] ?? null;
        $bolsa->id_orcamento = $orcamentoId;

        // Verificar se a família tem configurações que possam afetar a criação da bolsa, como limites de valor
        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        //? Não é necessário verificar se a família existe porque já foi verificado se o utilizador pertence à família, só passa se a família existir e o utilizador pertencer a ela.

        // Ver a configuração de valores
        if (!$familia->permitir_exceder_orcamento) {
            // Verificar o valor alocado de todas as bolsas existentes e somar com o valor da nova bolsa para garantir que não excede o orçamento.
            $bolsas = $orcamento->getBolsas()->all();

            //? Esta função 'array_reduce' percorre todas as bolsas e soma o valor_alocado de cada uma, começando com um valor inicial de 0.
            $totalValorBolsas = array_reduce($bolsas, function ($carry, $bolsa) {
                return $carry + $bolsa->valor_alocado;
            }, 0);

            // Verificar se o valor alocado da nova bolsa excede o orçamento disponível
            if (($totalValorBolsas + $bolsa->valor_alocado) > $orcamento->valor_total) {
                $this->response->statusCode = 400; // Bad Request
                return [
                    'message' => 'O valor alocado para esta bolsa excede o orçamento disponível.',
                    'status' => 'error',
                    'errors' => [
                        'valor_alocado' => ['O valor alocado excede o orçamento disponível.'],
                    ],
                ];
            }
        }

        if (!$bolsa->save()) {
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => 'Erro ao criar a bolsa.',
                'status' => 'error',
                'errors' => $bolsa->errors,
            ];
        }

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

        // Atualizar os campos da bolsa com os dados enviados pelo utilizador
        $bolsa->nome = $this->request->bodyParams['nome'] ?? null;
        $bolsa->valor_alocado = $this->request->bodyParams['valor_alocado'] ?? null;
        $bolsa->acesso_global = $this->request->bodyParams['acesso_global'] ?? null;

        // Verificar se a família tem configurações que possam afetar a atualização da bolsa, como limites de valor
        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if (!$familia->permitir_exceder_orcamento) {
            // Verificar o valor alocado de todas as bolsas existentes (excluindo a bolsa atual) e somar com o valor da bolsa atualizada para garantir que não excede o orçamento.
            $bolsas = $orcamento->getBolsas()->where(['<>', 'id', $bolsaId])->all();

            $totalValorBolsas = array_reduce($bolsas, function ($carry, $bolsa) {
                return $carry + $bolsa->valor_alocado;
            }, 0);

            // Verificar se o valor alocado da bolsa atualizada excede o orçamento disponível
            if (($totalValorBolsas + $bolsa->valor_alocado) > $orcamento->valor_total) {
                $this->response->statusCode = 400; // Bad Request
                return [
                    'message' => 'O valor alocado para esta bolsa excede o orçamento disponível.',
                    'status' => 'error',
                    'errors' => [
                        'valor_alocado' => ['O valor alocado excede o orçamento disponível.'],
                    ],
                ];
            }
        }

        if (!$bolsa->save()) {
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => 'Erro ao atualizar a bolsa.',
                'status' => 'error',
                'errors' => $bolsa->errors,
            ];
        }

        return [
            'message' => 'Bolsa atualizada com sucesso.',
            'status' => 'success',
            'bolsa' => $bolsa,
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

        // Verificar se a família tem configurações que possam afetar a atualização da bolsa, como limites de valor
        $familia = Familia::findOne(['id' => $familiaId, 'deleted_at' => null]);

        if (!$familia->permitir_exceder_orcamento) {
            // Verificar o valor alocado de todas as bolsas existentes (excluindo a bolsa atual) e somar com o valor da bolsa atualizada para garantir que não excede o orçamento.
            $bolsas = $orcamento->getBolsas()->where(['<>', 'id', $bolsaId])->all();

            $totalValorBolsas = array_reduce($bolsas, function ($carry, $bolsa) {
                return $carry + $bolsa->valor_alocado;
            }, 0);

            // Verificar se o valor alocado da bolsa atualizada excede o orçamento disponível
            if (($totalValorBolsas + $bolsa->valor_alocado) > $orcamento->valor_total) {
                $this->response->statusCode = 400; // Bad Request
                return [
                    'message' => 'O valor alocado para esta bolsa excede o orçamento disponível.',
                    'status' => 'error',
                    'errors' => [
                        'valor_alocado' => ['O valor alocado excede o orçamento disponível.'],
                    ],
                ];
            }
        }

        if (!$bolsa->save()) {
            $this->response->statusCode = 400; // Bad Request
            return [
                'message' => 'Erro ao atualizar a bolsa.',
                'status' => 'error',
                'errors' => $bolsa->errors,
            ];
        }

        return [
            'message' => 'Bolsa atualizada com sucesso.',
            'status' => 'success',
            'bolsa' => $bolsa,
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