<?php

namespace api\modules\v1\controllers;

use Yii;
use common\components\Table;
use common\models\User;
use common\models\SignupForm;
use common\models\LoginForm;

class AuthController extends BaseApiController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = $this->bearerAuthBehavior(['me']);

        return $behaviors;
    }

    protected function verbs()
    {
        $verbs = parent::verbs();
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
        $bodyParams = $this->request->bodyParams;
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        $typeErrors = [];
        $sanitized = [];
        foreach (['username', 'email', 'password'] as $field) {
            if (!array_key_exists($field, $bodyParams) || $bodyParams[$field] === null) {
                continue;
            }
            if (!is_string($bodyParams[$field])) {
                $typeErrors[$field] = ['Formato inválido. Deve ser texto.'];
                continue;
            }
            $sanitized[$field] = $bodyParams[$field];
        }

        if (!empty($typeErrors)) {
            return $this->error('Falha ao registar o utilizador.', 422, $typeErrors);
        }

        $model = new SignupForm();
        $model->load($sanitized, '');

        if ($user = $model->signup(Yii::$app->mailer, Yii::$app->params['supportEmail'], Yii::$app->name)) {
            return $this->success([
                'token' => $user->auth_key,
                'user' => [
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
        $bodyParams = $this->request->bodyParams;
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        $typeErrors = [];
        $sanitized = [];
        foreach (['username', 'password'] as $field) {
            if (!array_key_exists($field, $bodyParams) || $bodyParams[$field] === null) {
                continue;
            }
            if (!is_string($bodyParams[$field])) {
                $typeErrors[$field] = ['Formato inválido. Deve ser texto.'];
                continue;
            }
            $sanitized[$field] = $bodyParams[$field];
        }

        if (array_key_exists('rememberMe', $bodyParams) && $bodyParams['rememberMe'] !== null) {
            if (is_bool($bodyParams['rememberMe'])) {
                $sanitized['rememberMe'] = $bodyParams['rememberMe'];
            } elseif ($bodyParams['rememberMe'] === 0 || $bodyParams['rememberMe'] === 1 || $bodyParams['rememberMe'] === '0' || $bodyParams['rememberMe'] === '1') {
                $sanitized['rememberMe'] = (bool) $bodyParams['rememberMe'];
            } else {
                $typeErrors['rememberMe'] = ['Formato inválido. Deve ser booleano.'];
            }
        }

        if (!empty($typeErrors)) {
            return $this->error('Falha ao iniciar sessão.', 422, $typeErrors);
        }

        $model = new LoginForm();
        $model->load($sanitized, '');

        if ($model->validate()) {
            $user = User::findByUsername($model->username);

            if (empty($user->auth_key)) {
                $user->generateAuthKey();
                $user->save(false);
            }

            $user->loadRole();

            $canViewCodigo = Yii::$app->authManager->checkAccess($user->id, 'update' . ucfirst(Table::Familia->value));
            $extraFields = $canViewCodigo ? ['familia', 'familia.codigo'] : ['familia'];

            return $this->success([
                'token' => $user->auth_key,
                'user' => $user->toArray(
                    ['id', 'username', 'email', 'role'],
                    $extraFields
                ),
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
        if ($this->user === null) {
            return $this->error('Utilizador não autenticado.', 401);
        }

        $user = User::findOne($this->user->id);
        if ($user === null) {
            return $this->error('Utilizador não autenticado.', 401);
        }

        $user->loadRole();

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
}
