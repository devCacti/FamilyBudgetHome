<?php

namespace api\modules\v1\controllers;

// Incluir os modelos necessários
use api\modules\v1\components\BearerAuth;
use Yii;
use yii\rest\Controller; // Tipo de controller para APIs REST (Usado em 'extends Controller')

// Modelos Common
use common\models\User;
use common\models\SignupForm;
use common\models\LoginForm;

class AuthController extends Controller
{
    public ?User $user = null; // Propriedade para armazenar o utilizador autenticado

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => BearerAuth::class,
            'only' => ['me'],
            'auth' => function ($identity) {
                $this->user = $identity; // Armazenar o utilizador autenticado na propriedade $user
            },
        ];

        return $behaviors;
    }

    protected function verbs()
    {
        $verbs = parent::verbs();
        // Configurar os métodos para só aceitarem X
        $verbs['login'] = ['POST'];
        $verbs['signup'] = ['POST'];
        $verbs['me'] = ['GET'];
        return $verbs;
    }

    /**
     * Endpoint: /api/v1/auth/signup
     * 
     * Método: POST
     */
    public function actionSignup()
    {
        $model = new SignupForm();
        $model->load($this->request->bodyParams, '');

        if ($user = $model->signup(Yii::$app->mailer, Yii::$app->params['supportEmail'], Yii::$app->name)) {
            $this->response->statusCode = 201; // Created
            return [
                'message' => 'User created successfully.',
                'status' => 'success',
                'token' => $user->auth_key, // Permitir que o token de autenticação seja retornado após o registo
                'user' => [ // Retornar as informações do utilizador
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->loadRole(),
                ],
            ];
        }

        $this->response->statusCode = 422; // Unprocessable Entity
        return [
            'message' => 'User registration failed.',
            'status' => 'error',
            'errors' => $model->errors,
        ];
    }

    /**
     * Endpoint: /api/v1/auth/login
     * 
     * Método: POST
     */
    public function actionLogin()
    {
        $model = new LoginForm();
        $model->load($this->request->bodyParams, '');

        if ($model->validate()) {
            $user = User::findByUsername($model->username);

            if(empty($user->auth_key)) {
                // Gerar um novo auth_key se não existir
                $user->generateAuthKey();
                $user->save(false);
            }

            $user->loadRole(); // Carregar a role do utilizador

            $this->response->statusCode = 200; // OK
            return [
                'message' => 'Login successful.',
                'status' => 'success',
                'token' => $user->auth_key, // Retornar o token de autenticação
                'user' => $user->toArray(
                    ['id', 'username', 'email', 'role'], 
                    ['familia', 'familia.codigo']
                ), // Retornar apenas os campos necessários
            ];
        }

        $this->response->statusCode = 401; // Unauthorized
        return [
            'message' => 'Login failed.',
            'status' => 'error',
            'errors' => $model->errors,
        ];
    }

    /**
     * Endpoint: /api/v1/auth/me
     * 
     * Método: GET
     * 
     * Gets current user based on the provided auth token in the request header.
     */
    public function actionMe() {
        $userId = $this->user->id;

        if ($userId) {
            $user = User::findOne($userId);
            $user->loadRole(); // Carregar a role do utilizador
            $user->familia->owner->loadRole(); // Carregar a role do owner da família
            $this->response->statusCode = 200; // OK
            return [
                'message' => 'User authenticated.',
                'status' => 'success',
                'user' => $user->toArray(
                    ['id', 'username', 'email', 'role'], 
                    ['familia', 'familia.codigo']
                ), // Retornar apenas os campos necessários
            ];
        }

        $this->response->statusCode = 401; // Unauthorized
        return [
            'message' => 'User not authenticated.',
            'status' => 'error',
        ];
    }
}
