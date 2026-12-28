<?php

namespace api\modules\v1\controllers;

// Incluir os modelos necessários
use Yii;
use yii\rest\Controller; // Tipo de controller para APIs REST (Usado em 'extends Controller')

// Modelos Common
use common\models\Familia;
use common\models\Codigo;
use common\models\MembroFamilia;
use common\models\User;
use common\components\Role;
use common\components\Table;
use api\modules\v1\components\BearerAuth;

class FamiliaController extends Controller
{
    public ?User $user = null; // Propriedade para armazenar o utilizador autenticado

    public function behaviors()
    {
        $behaviors = parent::behaviors();

        // Adicionar autenticação via Bearer Token
        $behaviors['authenticator'] = [
            'class' => BearerAuth::class,
            'auth' => function ($identity) {
                $this->user = $identity; // Armazenar o utilizador autenticado na propriedade $user
            },
        ];

        return $behaviors;
    }

    /**
     * Configura os verbos HTTP permitidos para os endpoints do controller.
     *
     * @return array
     */
    protected function verbs()
    {
        $verbs = parent::verbs();

        // Configurar os métodos para só aceitarem X
        $verbs['create'] = ['POST'];
        $verbs['join'] = ['POST'];
        $verbs['view'] = ['GET'];
        $verbs['my-familia'] = ['GET'];
        $verbs['update'] = ['PUT'];
        $verbs['delete'] = ['DELETE'];
        $verbs['leave'] = ['DELETE'];

        return $verbs;
    }

    /**
     * Endpoint: /api/v1/familia/create
     * 
     * Método: POST
     * 
     * Creating the family makes the user the owner and leader of the family,
     * The user gets the role "lider" and gets a new record in the MembroFamilia table with the user as a member of the family.
     */
    public function actionCreate()
    {
        // Ver se o user atual tem permissão para criar uma família
        $createFamilyPermission = "create" . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $createFamilyPermission)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'O utilizador não tem permissões para criar uma família.',
                'status' => 'error',
            ];
        }

        $familia = new Familia();
        $familia->nome = $this->request->getBodyParam('nome'); // Obter o nome da família do corpo da requisição
        $familia->created_at = time();

        // Se foi possível guardar o registo da família, retornar uma resposta de sucesso
        if ($familia->save()) {
            // Adicionar o utilizador autenticado como membro da família
            $membroFamilia = new MembroFamilia();

            $membroFamilia->id_familia = $familia->id; 
            $membroFamilia->id_user = $this->user->id;

            $membroFamilia->save();

            // Atribuir a role de Owner ao utilizador que criou a família
            Role::set($this->user->id, Role::Owner);
            
            $this->response->statusCode = 201; // Created

            return [
                'message' => 'Familia created successfully.',
                'status' => 'success',
                'familia' => $familia->toArray([], ['codigo']), // Retornar a família criada, incluindo o owner e o código de convite
            ];
        }

        // Caso não seja possível guardar o registo, retornar uma resposta 422
        // Mudar a role do utilizador para "pendente" de novo.
        Role::set($this->user->id, Role::Pending);

        $this->response->statusCode = 422; // Unprocessable Entity
        return [
            'message' => 'Familia creation failed.',
            'status' => 'error',
            'errors' => $familia->errors,
        ];
    }

    /**
     * Endpoint: /api/v1/familia/{id}
     * 
     * Método: GET
     * 
     * The user must be a member of the family to view its details,
     * Determining if the user is a member of the family can be done by checking the MembroFamilia model for a record that matches both the family ID and the user ID.
     */
    public function actionView($id)
    {
        // Ver se o utilizador autenticado tem permissão para ver a família
        $viewFamilyPermission = "read" . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $viewFamilyPermission)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'O utilizador não tem permissões para ver a família.',
                'status' => 'error',
            ];
        }

        $familia = Familia::findOne([
            'id' => $id,
            'deleted_at' => null,
        ]);

        // Se um modelo não foi encontrado, retornar um erro
        if ($familia === null) {
            $this->response->statusCode = 404;

            return [
                "message" => "Familia não foi encontrada",
                "status" => "error"
            ];
        }

        // verificar que o user atual é membro da familia que quer ver
        if (!MembroFamilia::findOne(['id_familia' => $familia->id, 'id_user' => $this->user->id])) {
            $this->response->statusCode = 403;

            return [
                "message" => "Não és membro desta familia",
                "status" => "error",
            ];
        }

        // Verificar se o utilizador é lider ou membro (Membro já sabemos que é porque passou a condição anterior)
        //! A utilização do `Yii::$app` é exclusivo para esta operação (can)
        $isLeader = Yii::$app->authManager->checkAccess($this->user->id, "update" . ucfirst(Table::Familia->value));

        $this->response->statusCode = 200; // OK
        return [
            "message" => "Familia encontrada com sucesso",
            "status" => "success",
            "familia" => $isLeader
                ? $familia->toArray([], ['codigo'])
                : $familia
        ];
    }

    /**
     * Endpoint: /api/v1/familia/my-familia
     *
     * Método: GET
     *
     * This endpoint returns the family of the authenticated user, if they are a member of any family.
     * If the user is not a member of any family, it returns a 404 error.
     */
    public function actionMyFamilia()
    {
        $userId = $this->user->id;
        $user = User::findOne($userId);
        $familia = $user === null ? null : $user->familia;

        if ($familia === null) {
            $membroFamilia = MembroFamilia::findOne([
                'id_user' => $userId,
                'deleted_at' => null,
            ]);

            $this->response->statusCode = 404; // Not Found
            return [
                'message' => $membroFamilia === null
                    ? 'O utilizador não é membro de nenhuma família.'
                    : 'A família do utilizador não foi encontrada.',
                'status' => 'error',
            ];
        }

        $isLeader = Yii::$app->authManager->checkAccess($this->user->id, "update" . ucfirst(Table::Familia->value));

        // Retornar a família do utilizador com sucesso
        $this->response->statusCode = 200; // OK
        return [
            'message' => 'Familia encontrada com sucesso.',
            'status' => 'success',
            'familia' => $isLeader
                ? $familia->toArray([], ['codigo'])
                : $familia
        ];
    }

    /**
     * Endpoint: /api/familia/join/{id}
     * 
     * $id: Código de convite da família que o utilizador quer entrar
     * 
     * Método: POST
     */
    public function actionJoin($id)
    {
        // Ver se o utilizador autenticado tem permissão para entrar numa família
        $joinFamilyPermission = "create" . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $joinFamilyPermission)) {
            $this->response->statusCode = 403; // Forbidden
            return [
                'message' => 'O utilizador não tem permissões para entrar numa família.',
                'status' => 'error',
                'errors' => [ 'Permissões insuficientes.' ]
            ];
        }

        $codigo = Codigo::findOne(['codigo' => $id]);

        if ($codigo === null) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Código de convite inválido.',
                'status' => 'error',
            ];
        }

        $familia = Familia::findOne(['id_codigo' => $codigo->id, 'deleted_at' => null]);
        if ($familia === null) {
            $this->response->statusCode = 404; // Not Found
            return [
                'message' => 'Familia não encontrada.',
                'status' => 'error',
            ];
        }

        // Gerar um novo código de convite para a família
        $codeResult = $familia->newInvitationCode();

        // Verificar que o codigo convite é guardado com sucesso
        if (!$familia->save(false) || $codeResult === null) {
            $this->response->statusCode = 500; // Internal Server Error
            return [
                // Aqui não dizemos o que falhou, apenas dizemos que não deu.
                'message' => 'Falha ao entrar na família.',
                'status' => 'error',
                'errors' => $familia->errors,
            ];
        }

        // Verificar se o utilizador já tinha registo na família (apagado ou nao)
        $existingMember = MembroFamilia::findOne([
            'id_familia' => $familia->id,
            'id_user' => $this->user->id,
        ]);

        if ($existingMember !== null) {
            if ($existingMember->deleted_at === null) {
                $this->response->statusCode = 400; // Bad Request
                return [
                    'message' => 'O utilizador já é membro desta família.',
                    'status' => 'error',
                ];
            }

            // Se o utilizador já tinha registo na família, apenas atualizamos o deleted_at para null
            $existingMember->deleted_at = null;
            if (!$existingMember->save(false)) {
                $this->response->statusCode = 500; // Internal Server Error
                return [
                    'message' => 'Falha ao entrar na família.',
                    'status' => 'error',
                    'errors' => $existingMember->errors,
                ];
            }

            // Atribuir a role de membro ao utilizador que entrou na família
            Role::set($this->user->id, Role::Member);

            $this->response->statusCode = 200; // OK
            return [
                'message' => 'Entrou na familia com sucesso.',
                'status' => 'success',
                'familia' => $familia
            ];
        }

        // Adicionar o utilizador autenticado como membro da família
        $membroFamilia = new MembroFamilia();
        $membroFamilia->id_familia = $familia->id;
        $membroFamilia->id_user = $this->user->id;

        // Guardar o registo, caso dê, retornar uma resposta 200 OK com informação da família
        if ($membroFamilia->save()) {
            $this->response->statusCode = 200; // OK
            
            // Atribuir a role de membro ao utilizador que entrou na família
            Role::set($this->user->id, Role::Member); 

            return [
                'message' => 'Joined familia successfully.',
                'status' => 'success',
                'familia' => $familia
            ];
        }

        // Caso não seja possível guardar o registo, retornar uma resposta 422 (Por alguma raazão não foi possível guardar o registo)
        $this->response->statusCode = 422; // Unprocessable Entity
        return [
            'message' => 'Failed to join familia.',
            'status' => 'error',
            'errors' => $membroFamilia->errors,
        ];
    }

    /**
     * Endpoint: /api/familia/{id}/leave
     * 
     * Método: DELETE
     * Remove o utilizador autenticado da família
     */
    public function actionLeave($id) {
        $model = Familia::findOne([
            'id' => $id,
            'deleted_at' => null,
        ]);

        $membroFamilia = MembroFamilia::isUserMemberOfFamily($this->user->id, $id);

        // Se um modelo não foi encontrado, retornar um erro
        if ($model === null || $membroFamilia === false) {
            $this->response->statusCode = 404;
            return [
                "message" => "Familia não foi encontrada",
                "status" => "error"
            ];
        }

        // Verificar se o utilizador não é o owner da família, pois o owner não pode sair da família sem antes transferir a propriedade
        if (Yii::$app->user->can(Role::Owner)) {
            $this->response->statusCode = 403;
            return [
                "message" => "O owner da família não pode sair da família sem antes transferir a propriedade.",
                "status" => "error",
                "errors" => [ "O owner da família não pode sair da família sem antes transferir a propriedade." ]
            ];
        }

        // Remover o utilizador da família, meter como deleted_at, e mudar a role para "pendente"
        MembroFamilia::updateAll(
            ['deleted_at' => time()],
            ['id_familia' => $model->id, 'id_user' => $this->user->id]
        );

        // Define a role do utilizador para "pendente"
        Role::set($this->user->id, Role::Pending);

        $this->response->statusCode = 200; // OK
        return [
            "message" => "Saiu da familia com sucesso",
            "status" => "success"
        ];
    }

    /**
     * Endpoint: /api/familia/{id}
     * 
     * Método: PUT
     * Recebe um JSON com os campos todos, e atualiza tudo (exceto as datas de criação e atualização)
     */
    public function actionUpdate($id)
    {
        $model = Familia::findOne([
            'id' => $id,
            'deleted_at' => null,
        ]);

        // Se um modelo não foi encontrado, retornar um erro
        if ($model === null) {
            $this->response->statusCode = 404;

            return [
                "message" => "Familia não foi encontrada",
                "status" => "error"
            ];
        }

        // verificar que o user atual é líder da família que quer atualizar
        // Tem que ter a role de "lider" para poder atualizar a família
        // Tem que ser membro da família para poder atualizar a família
        if (!Yii::$app->authManager->checkAccess($this->user->id, "edit" + Table::Familia->value) 
            || !MembroFamilia::findOne(['id_familia' => $model->id, 'id_user' => $this->user->id])) {
            $this->response->statusCode = 403;

            return [
                "message" => "Não tens permissões para atualizar esta família",
                "status" => "error",
                "errors" => [ "Permissões insuficientes." ]
            ];
        }

        // Atualizar os campos do modelo com os dados recebidos no corpo da requisição
        $model->load($this->request->getBodyParams(), '');

        // Guardar as alterações no modelo
        if ($model->save()) {
            $model->owner->loadRole(); // Carregar a role do owner da família
            $this->response->statusCode = 200; // OK
            return [
                "message" => "Familia atualizada com sucesso",
                "status" => "success",
                "familia" => $model->toArray([], ['owner', 'codigo']),
            ];
        }

        $this->response->statusCode = 422; // Unprocessable Entity
        return [
            "message" => "Falha na atualização da familia",
            "status" => "error",
            "errors" => $model->errors,
        ];
    }

    /**
     * Endpoint: /api/familia/{id}
     * 
     * Método: DELETE
	 * Soft Delete: nao apaga a linha, apenas preenche o deleted_at
     */
    public function actionDelete($id)
    {
		// Verificar se o user atual tem premissão para eliminar a familia
        $deleteFamilyPermission = "delete" . ucfirst(Table::Familia->value);
		if (!Yii::$app->authManager->checkAccess($this->user->id, $deleteFamilyPermission)) {
			$this->response->statusCode = 403;

			return [
				"message" => "Não tens permissões para apagar esta família",
				"status" => "error",
				"errors" => [ "Permissões insuficientes." ]
			];
		}

		$model = Familia::findOne([
			"id" => $id,
			"deleted_at" => null,
		]);


		// Se um modelo não foi encontrado, retornar um erro
		if ($model === null) {
			$this->response->statusCode = 404;

			return [
				"message" => "Familia não foi encontrada",
				"status" => "error"
			];
		}

		$model->deleted_at = time();

		if (!$model->save(false)) {
			$this->response->statusCode = 500;

			return [
				"message" => "Falha na eliminição da familia",
				"status" => "error",
				"errors" => $model->errors

			];
		}

        $deletedModel = $model; // Guardar o modelo antes de eliminar os membros

        // Remvover todos os membros da família e definir a role deles para "pendente"
        // Isto inclui o owner
        $model->removeAllMembers();

        // Eliminar verdadeiramente a família da base de dados
        $model->deleted_at = time();

        $model->save(false);

        // Update user role
        Role::set($this->user->id, Role::Pending);

        $this->response->statusCode = 200; 
        return [
            "message" => "Familia eliminada com sucesso",
            "status" => "success",
            "familia" => $deletedModel->toArray([], ['codigo']),
        ];
    }
}
