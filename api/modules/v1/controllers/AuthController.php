<?php

namespace api\modules\v1\controllers;

// Incluir os modelos necessários
use api\modules\v1\components\BearerAuth;
use Yii;

// Modelos Common
use common\components\Table;
use common\models\User;
use common\models\SignupForm;
use common\models\LoginForm;

class AuthController extends BaseApiController
{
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
            return $this->success([
                'token' => $user->auth_key, // Permitir que o token de autenticação seja retornado após o registo
                'user' => [ // Retornar as informações do utilizador
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->loadRole(),
                ],
            ], 'Utilizador criado com sucesso.', 201);
        }

        return $this->error('Falha ao registar o utilizador.', 422, $model->errors);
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

            if (empty($user->auth_key)) {
                // Gerar um novo auth_key se não existir
                $user->generateAuthKey();
                $user->save(false);
            }

            $user->loadRole(); // Carregar a role do utilizador

            $canViewCodigo = Yii::$app->authManager->checkAccess($user->id, 'update' . ucfirst(Table::Familia->value));
            $extraFields = $canViewCodigo ? ['familia', 'familia.codigo'] : ['familia'];

            return $this->success([
                'token' => $user->auth_key, // Retornar o token de autenticação
                'user' => $user->toArray(
                    ['id', 'username', 'email', 'role'],
                    $extraFields
                ), // Retornar apenas os campos necessários
            ], 'Login efetuado com sucesso.', 200);
        }

        return $this->error('Falha ao iniciar sessão.', 401, $model->errors);
    }

    /**
     * Endpoint: /api/v1/auth/me
     * 
     * Método: GET
     * 
     * Gets current user based on the provided auth token in the request header.
     */
    public function actionMe()
    {
        $userId = $this->user->id;

        if ($userId) {
            $user = User::findOne($userId);
            $user->loadRole(); // Carregar a role do utilizador
            $user->familia->owner->loadRole(); // Carregar a role do owner da família

            $canViewCodigo = Yii::$app->authManager->checkAccess($user->id, 'update' . ucfirst(Table::Familia->value));
            $extraFields = $canViewCodigo ? ['familia', 'familia.codigo'] : ['familia'];

            return $this->success(
                $user->toArray(
                    ['id', 'username', 'email', 'role'],
                    $extraFields
                ),
                'Utilizador autenticado.',
                200
            );
        }

        return $this->error('Utilizador não autenticado.', 401);
    }
}
