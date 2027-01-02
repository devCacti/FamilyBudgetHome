<?php

declare(strict_types=1);

namespace api\tests\Unit\Controllers;

use api\modules\v1\controllers\AuthController;
use common\components\Role;
use common\models\User;

final class AuthControllerTest extends ApiControllerTestCase
{
    public function testSignupLoginAndMeNormalMultiUserFlow(): void
    {
        // 1. Signup cria utilizador com role 'pending' e devolve token (201)
        [$status, $body] = $this->runApiAction(
            AuthController::class,
            'auth',
            'signup',
            'POST',
            [],
            [
                'username' => 'novo_user',
                'email' => 'novo_user@example.test',
                'password' => 'Password123!',
            ]
        );

        verify($status)->equals(201);
        verify($body['status'])->equals('success');
        verify($body['data']['token'])->notEmpty();
        verify($body['data']['user']['username'])->equals('novo_user');
        verify($body['data']['user']['role'])->equals(Role::Pending);

        // 2. /me com utilizador pending (sem família) devolve 200 e familia = null (sem erro 500)
        $pendingToken = $body['data']['token'];
        [$meStatus, $meBody] = $this->runApiAction(
            AuthController::class,
            'auth',
            'me',
            'GET',
            [],
            [],
            $pendingToken
        );

        verify($meStatus)->equals(200);
        verify($meBody['status'])->equals('success');
        verify($meBody['data']['role'])->equals(Role::Pending);
        verify($meBody['data']['familia'])->null();

        // 3. Login e /me com Owner vs Member da mesma família (visibilidade do código de convite)
        $owner = $this->createUser('owner_auth', Role::Owner, 'Segredo123!');
        $familia = $this->createFamilyWithOwner($owner, 'Família Auth');
        $member = $this->createUser('member_auth', Role::Member, 'Segredo123!');
        $this->addMemberToFamily($familia, $member, Role::Member);

        [$ownerLoginStatus, $ownerLogin] = $this->runApiAction(
            AuthController::class,
            'auth',
            'login',
            'POST',
            [],
            ['username' => 'owner_auth', 'password' => 'Segredo123!']
        );
        verify($ownerLoginStatus)->equals(200);
        verify($ownerLogin['data']['user']['role'])->equals(Role::Owner);
        verify($ownerLogin['data']['user']['familia'])->arrayHasKey('codigo');

        [$memberLoginStatus, $memberLogin] = $this->runApiAction(
            AuthController::class,
            'auth',
            'login',
            'POST',
            [],
            ['username' => 'member_auth', 'password' => 'Segredo123!']
        );
        verify($memberLoginStatus)->equals(200);
        verify($memberLogin['data']['user']['role'])->equals(Role::Member);
        verify($memberLogin['data']['user']['familia'])->arrayHasNotKey('codigo');

        // /me para owner mostra codigo; para member esconde codigo
        [, $ownerMe] = $this->runApiAction(AuthController::class, 'auth', 'me', 'GET', [], [], $owner->auth_key);
        verify($ownerMe['data']['familia'])->arrayHasKey('codigo');

        [, $memberMe] = $this->runApiAction(AuthController::class, 'auth', 'me', 'GET', [], [], $member->auth_key);
        verify($memberMe['data']['familia'])->arrayHasNotKey('codigo');
    }

    public function testUserErrorsOnSignupLoginAndAuthentication(): void
    {
        $existing = $this->createUser('duplicado', Role::Pending, 'Password123!');

        // Username duplicado + password curta -> 422
        [$status, $body] = $this->runApiAction(
            AuthController::class,
            'auth',
            'signup',
            'POST',
            [],
            [
                'username' => $existing->username,
                'email' => 'invalido-email',
                'password' => '123',
            ]
        );
        verify($status)->equals(422);
        verify($body['status'])->equals('error');
        verify($body['data']['errors'])->arrayHasKey('username');
        verify($body['data']['errors'])->arrayHasKey('email');
        verify($body['data']['errors'])->arrayHasKey('password');

        // Password errada -> 401
        [$loginStatus, $loginBody] = $this->runApiAction(
            AuthController::class,
            'auth',
            'login',
            'POST',
            [],
            ['username' => 'duplicado', 'password' => 'Errada123!']
        );
        verify($loginStatus)->equals(401);
        verify($loginBody['status'])->equals('error');

        // /me sem token, token falso e utilizador inativo -> 401
        [$noTokenStatus, $noTokenBody] = $this->runApiAction(AuthController::class, 'auth', 'me', 'GET');
        verify($noTokenStatus)->equals(401);
        verify($noTokenBody['status'])->equals('error');

        [$badTokenStatus] = $this->runApiAction(AuthController::class, 'auth', 'me', 'GET', [], [], 'token-inexistente');
        verify($badTokenStatus)->equals(401);

        $inactive = $this->createUser('inativo_user', Role::Pending, 'Password123!', User::STATUS_INACTIVE);
        [$inactiveStatus] = $this->runApiAction(AuthController::class, 'auth', 'me', 'GET', [], [], $inactive->auth_key);
        verify($inactiveStatus)->equals(401);

        // Verbo HTTP errado -> 405
        [$wrongVerbStatus, $wrongVerbBody] = $this->runApiAction(AuthController::class, 'auth', 'login', 'GET');
        verify($wrongVerbStatus)->equals(405);
        verify($wrongVerbBody['status'])->equals('error');
    }

    public function testStrangePayloadsDoNotCauseServerError500(): void
    {
        // Enviar arrays, inteiros e booleans em campos string typed (strict_types=1 em LoginForm/SignupForm)
        [$signupStatus, $signupBody] = $this->runApiAction(
            AuthController::class,
            'auth',
            'signup',
            'POST',
            [],
            [
                'username' => ['array_invalido'],
                'email' => 99999,
                'password' => true,
            ]
        );
        verify($signupStatus)->equals(422);
        verify($signupBody['status'])->equals('error');

        [$loginStatus, $loginBody] = $this->runApiAction(
            AuthController::class,
            'auth',
            'login',
            'POST',
            [],
            [
                'username' => 12345,
                'password' => ['nao_string'],
                'rememberMe' => 'valor_estranho',
            ]
        );
        verify($loginStatus)->equals(422);
        verify($loginBody['status'])->equals('error');

        // Body completamente vazio -> 401 no login e 422 no signup (nunca 500)
        [$emptyLoginStatus] = $this->runApiAction(AuthController::class, 'auth', 'login', 'POST', [], []);
        verify($emptyLoginStatus)->equals(401);

        [$emptySignupStatus] = $this->runApiAction(AuthController::class, 'auth', 'signup', 'POST', [], []);
        verify($emptySignupStatus)->equals(422);
    }
}
