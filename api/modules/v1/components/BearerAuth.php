<?php

namespace api\modules\v1\components;

use common\models\User;
use yii\filters\auth\AuthMethod;

class BearerAuth extends AuthMethod
{
    public $auth; // callable que recebe o user autenticado

    public function authenticate($user, $request, $response)
    {
        // Ir buscar o token de autenticação
        $header = $request->getHeaders()->get('Authorization');

        // Se estiver um token com o formato correto
        if ($header && preg_match('/^Bearer\s+(.*?)$/', $header, $m)) {

            // Ir buscar o user pelo seu token de autenticação
            $identity = User::findIdentityByAccessToken($m[1]);

            // Se houver uma 'identidade'
            if ($identity) {
                if ($this->auth) { // Se houver função de callback
                    // Chamar essa função e passar o user autenticado
                    call_user_func($this->auth, $identity);
                }
                // Retornar o user autenticado
                return $identity;
            }
        }
        
        // Não teve autenticação válida
        return null; // => 401
    }
}