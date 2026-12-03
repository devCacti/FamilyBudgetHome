<?php

namespace backend\modules\api\controllers;

// Incluir os modelos necessários
use Yii;
use yii\rest\Controller; // Tipo de controller para APIs REST (Usado em 'extends Controller')

// Modelos Common
use common\models\Familia;
use common\models\MembroFamilia;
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
     * Endpoint: /backend/web/api/familia/create
     * 
     * Método: POST
     */
    public function actionCreate()
    {
        $model = new Familia();
        $model->nome = Yii::$app->request->getBodyParam('nome'); // Obter o nome da família do corpo da requisição

        // Obter o ID do usuário autenticado (owner_id)
        $model->owner_id = Yii::$app->user->id;

        // Se foi possível guardar o registo da família, retornar uma resposta de sucesso
        if ($model->save()) {
            Yii::$app->response->statusCode = 201; // Created
            return [
                'message' => 'Familia created successfully.',
                'status' => 'success',
                'familia' => $model->toArray([], ['owner']),
            ];
        }

        Yii::$app->response->statusCode = 422; // Unprocessable Entity
        return [
            'message' => 'Familia creation failed.',
            'status' => 'error',
            'errors' => $model->errors,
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
        $model = Familia::findOne([
            'codigo_convite' => $id,
            'deleted_at' => null,
        ]);

        // Caso o modelo não seja encontrado, retornar um erro 404 not found
        if ($model === null) {
            Yii::$app->response->statusCode = 404; // Not Found
            return [
                'message' => 'Familia não encontrada.',
                'status' => 'error',
            ];
        }

        // Verificar se o utilizador já é membro da família
        $membroExistente = MembroFamilia::findOne([
            'id_familia' => $model->id,
            'id_user' => Yii::$app->user->id,
        ]);

        // Se o utilizador já for membro da família, retornar um erro
        if ($membroExistente !== null) {
            Yii::$app->response->statusCode = 400; // Bad Request
            return [
                'message' => 'O utilizador já é membro desta família.',
                'status' => 'error',
            ];
        }

        // Gerar um novo código de convite para a família
        $codeResult = $model->newInvitationCode();

        // Verificar que o codigo convite é guardado com sucesso
        if (!$model->save(false) || $codeResult === null) {
            Yii::$app->response->statusCode = 500; // Internal Server Error
            return [
                // Aqui não dizemos o que falhou, apenas dizemos que não deu.
                'message' => 'Falha ao entrar na família.',
                'status' => 'error',
                'errors' => $model->errors,
            ];
        }

        // Adicionar o utilizador autenticado como membro da família
        $membroFamilia = new MembroFamilia();
        $membroFamilia->id_familia = $model->id;
        $membroFamilia->id_user = Yii::$app->user->id;

        // Guardar o registo, caso dê, retornar uma resposta 200 OK com informação da família
        if ($membroFamilia->save()) {
            Yii::$app->response->statusCode = 200; // OK
            return [
                'message' => 'Joined familia successfully.',
                'status' => 'success',
                'familia' => $model->toArray([], ['owner']),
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
                "familia" => $model,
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

        Yii::$app->response->statusCode = 200; 
        return [
            "message" => "Familia eliminada com sucesso",
            "status" => "success",
            "familia" => $model,
        ];
    }
}
