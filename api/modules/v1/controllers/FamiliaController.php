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
use common\components\FamiliaRole;
use yii\filters\auth\HttpBearerAuth;

class FamiliaController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        // Adicionar autenticação via Bearer Token
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
        ];

        // Adicionar filtro de verbos para os endpoints do controller
        $behaviors['verbFilter'] = [
            'class' => \yii\filters\VerbFilter::class,
            'actions' => [
                'create' => ['POST'], // Apenas permitir POST para o endpoint create
                'join' => ['POST'], // Apenas permitir POST para o endpoint join
                'delete' => ['DELETE'], // Apenas permitir DELETE para o endpoint delete
            ],
        ];

        return $behaviors;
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
        // Ver se o user atual já criou uma família ou se já é membro de uma família
        $userId = Yii::$app->user->id;
        $alreadyInFamily = MembroFamilia::isUserMemberOfAnyActiveFamily($userId);

        if ($alreadyInFamily) {
            Yii::$app->response->statusCode = 400; // Bad Request
            return [
                'message' => 'O utilizador já é membro de uma família.',
                'status' => 'error',
            ];
        }

        $model = new Familia();
        $model->nome = Yii::$app->request->getBodyParam('nome'); // Obter o nome da família do corpo da requisição

        // Obter o ID do usuário autenticado (owner_id)
        $model->owner_id = Yii::$app->user->id;

        // Se foi possível guardar o registo da família, retornar uma resposta de sucesso
        if ($model->save()) {
            // Adicionar o utilizador autenticado como membro da família
            $membroFamilia = new MembroFamilia();

            $membroFamilia->id_familia = $model->id; 
            $membroFamilia->id_user = Yii::$app->user->id;

            $membroFamilia->save();

            // Atribuir a role de líder ao utilizador que criou a família
            FamiliaRole::set(Yii::$app->user->id, FamiliaRole::LEADER);
            
            Yii::$app->response->statusCode = 201; // Created

            return [
                'message' => 'Familia created successfully.',
                'status' => 'success',
                'familia' => $model->toArray([], ['owner', 'codigo']),
            ];
        }

        // Caso não seja possível guardar o registo, retornar uma resposta 422
        // Mudar a role do utilizador para "pendente" de novo.
        FamiliaRole::set(Yii::$app->user->id, FamiliaRole::PENDING);

        Yii::$app->response->statusCode = 422; // Unprocessable Entity
        return [
            'message' => 'Familia creation failed.',
            'status' => 'error',
            'errors' => $model->errors,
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
        $model = Familia::findOne([
            'id' => $id,
            'deleted_at' => null,
        ]);

        // Se um modelo não foi encontrado, retornar um erro
        if ($model === null) {
            Yii::$app->response->statusCode = 404;

            return [
                "message" => "Familia não foi encontrada",
                "status" => "error"
            ];
        }

        // verificar que o user atual é membro da familia que quer ver
        if (!MembroFamilia::findOne(['id_familia' => $model->id, 'id_user' => Yii::$app->user->id])) {
            Yii::$app->response->statusCode = 403;

            return [
                "message" => "Não és membro desta familia",
                "status" => "error",
            ];
        }

        // Verificar se o utilizador é lider ou membro (Membro já sabemos que é porque passou a condição anterior)
        $isLeader = Yii::$app->user->can("lider");

        $extraFields = $isLeader ? ['owner', 'codigo'] : ['owner'];

        Yii::$app->response->statusCode = 200; // OK
        return [
            "message" => "Familia encontrada com sucesso",
            "status" => "success",
            "familia" => $model->toArray([], $extraFields),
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
        $userId = Yii::$app->user->id;
        $user = User::findOne($userId);
        $familia = $user === null ? null : $user->familia;

        if ($familia === null) {
            $membroFamilia = MembroFamilia::findOne([
                'id_user' => $userId,
                'deleted_at' => null,
            ]);

            Yii::$app->response->statusCode = 404; // Not Found
            return [
                'message' => $membroFamilia === null
                    ? 'O utilizador não é membro de nenhuma família.'
                    : 'A família do utilizador não foi encontrada.',
                'status' => 'error',
            ];
        }

        // Retornar a família do utilizador com sucesso
        Yii::$app->response->statusCode = 200; // OK
        return [
            'message' => 'Familia encontrada com sucesso.',
            'status' => 'success',
            'familia' => $familia->toArray([], ['owner', 'codigo']),
        ];
    }

    /**
     * Endpoint: /backend/web/api/familia/join/{id}
     * 
     * $id: Código de convite da família que o utilizador quer entrar
     * 
     * Método: POST
     */
    public function actionJoin($id)
    {
        $codigo = Codigo::findOne(['codigo' => $id]);

        if ($codigo === null) {
            Yii::$app->response->statusCode = 404; // Not Found
            return [
                'message' => 'Código de convite inválido.',
                'status' => 'error',
            ];
        }

        $familia = Familia::findOne(['id_codigo' => $codigo->id, 'deleted_at' => null]);
        if ($familia === null) {
            Yii::$app->response->statusCode = 404; // Not Found
            return [
                'message' => 'Familia não encontrada.',
                'status' => 'error',
            ];
        }

        // Impedir que o utilizador entre se já pertencer a qualquer família ativa
        if (MembroFamilia::isUserMemberOfAnyActiveFamily(Yii::$app->user->id)) {
            Yii::$app->response->statusCode = 400; // Bad Request
            return [
                'message' => 'O utilizador já é membro de uma família.',
                'status' => 'error',
            ];
        }

        // Gerar um novo código de convite para a família
        $codeResult = $familia->newInvitationCode();

        // Verificar que o codigo convite é guardado com sucesso
        if (!$familia->save(false) || $codeResult === null) {
            Yii::$app->response->statusCode = 500; // Internal Server Error
            return [
                // Aqui não dizemos o que falhou, apenas dizemos que não deu.
                'message' => 'Falha ao entrar na família.',
                'status' => 'error',
                'errors' => $familia->errors,
            ];
        }

        // Adicionar o utilizador autenticado como membro da família
        $membroFamilia = new MembroFamilia();
        $membroFamilia->id_familia = $familia->id;
        $membroFamilia->id_user = Yii::$app->user->id;

        // Guardar o registo, caso dê, retornar uma resposta 200 OK com informação da família
        if ($membroFamilia->save()) {
            Yii::$app->response->statusCode = 200; // OK
            
            // Atribuir a role de membro ao utilizador que entrou na família
            FamiliaRole::set(Yii::$app->user->id, FamiliaRole::MEMBER); 
            
            return [
                'message' => 'Joined familia successfully.',
                'status' => 'success',
                'familia' => $familia->toArray([], ['owner']),
            ];
        }

        // Caso não seja possível guardar o registo, retornar uma resposta 422 (Por alguma raazão não foi possível guardar o registo)
        Yii::$app->response->statusCode = 422; // Unprocessable Entity
        return [
            'message' => 'Failed to join familia.',
            'status' => 'error',
            'errors' => $membroFamilia->errors,
        ];
    }

    /**
     * Endpoint: /backend/web/api/familia/{id}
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
            Yii::$app->response->statusCode = 404;

            return [
                "message" => "Familia não foi encontrada",
                "status" => "error"
            ];
        }

        // verificar que o user atual é líder da família que quer atualizar
        // Tem que ter a role de "lider" para poder atualizar a família
        // Tem que ser membro da família para poder atualizar a família
        if (!Yii::$app->user->can("editFamily") || !MembroFamilia::findOne(['id_familia' => $model->id, 'id_user' => Yii::$app->user->id])) {
            Yii::$app->response->statusCode = 403;

            return [
                "message" => "Não tens permissões para atualizar esta família",
                "status" => "error",
                "errors" => [ "Permissões insuficientes." ]
            ];
        }

        // Atualizar os campos do modelo com os dados recebidos no corpo da requisição
        $model->load(Yii::$app->request->getBodyParams(), '');

        // Guardar as alterações no modelo
        if ($model->save()) {
            Yii::$app->response->statusCode = 200; // OK
            return [
                "message" => "Familia atualizada com sucesso",
                "status" => "success",
                "familia" => $model->toArray([], ['owner', 'codigo']),
            ];
        }

        Yii::$app->response->statusCode = 422; // Unprocessable Entity
        return [
            "message" => "Falha na atualização da familia",
            "status" => "error",
            "errors" => $model->errors,
        ];
    }

    /**
     * Endpoint: /backend/web/api/familia/{id}
     * 
     * Método: DELETE
	 * Soft Delete: nao apaga a linha, apenas preenche o deleted_at
     */
    public function actionDelete($id)
    {
		// Verificar se o user atual tem premissão para eliminar a familia
		if (!Yii::$app->user->can("eliminateFamily")) {
			Yii::$app->response->statusCode = 403;

			return [
				"message" => "Não tens permissões para apagar esta família",
				"status" => "error",

			];
		}

		$model = Familia::findOne([
			"id" => $id,
			"deleted_at" => null,
		]);


		// Se um modelo não foi encontrado, retornar um erro
		if ($model === null) {
			Yii::$app->response->statusCode = 404;

			return [
				"message" => "Familia não foi encontrada",
				"status" => "error"
			];
		}

		// verificar que o user atual é o owner da familia que quer eliminar
		if ($model->owner_id != Yii::$app->user->id) {
			Yii::$app->response->statusCode = 403;

			return [
				"message" => "Não és o dono desta familia",
				"status" => "error",
			];
		}

		$model->deleted_at = time();

		if (!$model->save(false)) {
			Yii::$app->response->statusCode = 500;

			return [
				"message" => "Falha na eliminição da familia",
				"status" => "error",
				"errors" => $model->errors

			];
		}

        // Remvover todos os membros da família e definir a role deles para "pendente"
        $model->removeAllMembers();

        // Eliminar verdadeiramente a família da base de dados
        $model->delete();

        Yii::$app->response->statusCode = 200; 
        return [
            "message" => "Familia eliminada com sucesso",
            "status" => "success",
            "familia" => $model
        ];
    }
}
