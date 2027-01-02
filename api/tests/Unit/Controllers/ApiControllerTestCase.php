<?php

declare(strict_types=1);

namespace api\tests\Unit\Controllers;

use Codeception\Test\Unit;
use api\tests\Support\UnitTester;
use common\components\Role;
use common\models\AtribuicaoBolsa;
use common\models\Bolsa;
use common\models\Familia;
use common\models\MembroFamilia;
use common\models\Orcamento;
use common\models\Rendimento;
use common\models\User;
use Yii;
use yii\rest\Serializer;
use yii\web\HttpException;
use yii\web\Response;

abstract class ApiControllerTestCase extends Unit
{
    protected UnitTester $tester;

    /**
     * Cria um utilizador na BD de testes com a role indicada.
     */
    protected function createUser(
        string $username,
        string $role = Role::Pending,
        string $password = 'Password123!',
        int $status = User::STATUS_ACTIVE
    ): User {
        $user = new User();
        $user->username = $username;
        $user->email = $username . '@example.test';
        $user->status = $status;
        $user->setPassword($password);
        $user->generateAuthKey();
        $user->generateEmailVerificationToken();
        verify($user->save())->true();

        Role::set($user->id, $role);

        return $user;
    }

    /**
     * Cria uma família com o respetivo owner (ou membro) associado.
     */
    protected function createFamilyWithOwner(
        User $owner,
        string $nome = 'Família Teste',
        int $permitirExcederOrcamento = 0,
        int $permitirExcederBolsa = 0
    ): Familia {
        $now = time();
        $familia = new Familia();
        $familia->nome = $nome;
        $familia->permitir_exceder_orcamento = $permitirExcederOrcamento;
        $familia->permitir_exceder_bolsa = $permitirExcederBolsa;
        $familia->created_at = $now;
        $familia->updated_at = $now;
        verify($familia->save())->true();

        $this->addMemberToFamily($familia, $owner, Role::Owner);

        return $familia;
    }

    /**
     * Associa um utilizador existente a uma família com a role indicada.
     */
    protected function addMemberToFamily(Familia $familia, User $user, string $role = Role::Member): MembroFamilia
    {
        $now = time();
        $membro = new MembroFamilia();
        $membro->id_familia = $familia->id;
        $membro->id_user = $user->id;
        $membro->created_at = $now;
        $membro->updated_at = $now;
        verify($membro->save())->true();

        Role::set($user->id, $role);

        return $membro;
    }

    /**
     * Cria um orçamento para a família indicada.
     */
    protected function createOrcamentoForFamily(Familia $familia, ?int $mes = null, ?int $ano = null): Orcamento
    {
        $orcamento = Orcamento::createOrcamento(
            $familia->id,
            $mes ?? (int) date('n'),
            $ano ?? (int) date('Y')
        );
        verify($orcamento->save())->true();

        return $orcamento;
    }

    /**
     * Cria um rendimento associado a um orçamento.
     */
    protected function createRendimentoForOrcamento(
        Orcamento $orcamento,
        string $nome = 'Salário Base',
        float $valor = 2000.0,
        int $mensal = 1,
        ?User $criador = null
    ): Rendimento {
        if ($criador === null) {
            $membro = MembroFamilia::find()
                ->where(['id_familia' => $orcamento->id_familia, 'deleted_at' => null])
                ->orderBy(['created_at' => SORT_ASC])
                ->one();
            verify($membro)->notNull();
            $criadorId = (int) $membro->id_user;
        } else {
            $criadorId = (int) $criador->id;
        }

        $now = time();
        $rendimento = new Rendimento();
        $rendimento->id_orcamento = $orcamento->id;
        $rendimento->id_criador = $criadorId;
        $rendimento->nome = $nome;
        $rendimento->valor = $valor;
        $rendimento->mensal = $mensal;
        $rendimento->created_at = $now;
        $rendimento->updated_at = $now;
        verify($rendimento->save())->true();

        return $rendimento;
    }

    /**
     * Cria uma bolsa associada a um orçamento.
     */
    protected function createBolsaForOrcamento(
        Orcamento $orcamento,
        string $nome = 'Supermercado',
        float $valorAlocado = 500.0,
        int $mensal = 1
    ): Bolsa {
        $now = time();
        $bolsa = new Bolsa();
        $bolsa->id_orcamento = $orcamento->id;
        $bolsa->nome = $nome;
        $bolsa->valor_alocado = $valorAlocado;
        $bolsa->mensal = $mensal;
        $bolsa->created_at = $now;
        $bolsa->updated_at = $now;
        verify($bolsa->save())->true();

        return $bolsa;
    }

    /**
     * Atribui um utilizador a uma bolsa na tabela atribuicao_bolsa.
     */
    protected function assignUserToBolsa(Bolsa $bolsa, User $user): AtribuicaoBolsa
    {
        $now = time();
        $atribuicao = new AtribuicaoBolsa();
        $atribuicao->id_bolsa = $bolsa->id;
        $atribuicao->id_user = $user->id;
        $atribuicao->created_at = $now;
        $atribuicao->updated_at = $now;
        verify($atribuicao->save())->true();

        return $atribuicao;
    }

    /**
     * Serializa recursivamente modelos ActiveRecord num array puro tal como a resposta JSON REST.
     *
     * @param mixed $value
     * @return mixed
     */
    private function normalizePayload($value)
    {
        $serializer = new Serializer();
        if (is_object($value)) {
            return $serializer->serialize($value);
        }
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = $this->normalizePayload($v);
            }
            return $out;
        }
        return $value;
    }

    /**
     * Executa uma action de um controller V1 passando por todos os behaviors (VerbFilter, BearerAuth, AccessControl)
     * e devolve [statusCode, responseArray].
     *
     * @param string $controllerClass
     * @param string $controllerId
     * @param string $actionId
     * @param string $method
     * @param array $actionParams
     * @param mixed $bodyParams
     * @param string|null $bearerToken
     * @return array{0: int, 1: array}
     */
    protected function runApiAction(
        string $controllerClass,
        string $controllerId,
        string $actionId,
        string $method,
        array $actionParams = [],
        $bodyParams = [],
        ?string $bearerToken = null
    ): array {
        $_SERVER['REQUEST_METHOD'] = strtoupper($method);

        $request = Yii::$app->request;
        $request->headers->removeAll();
        if ($bearerToken !== null) {
            $request->headers->set('Authorization', 'Bearer ' . $bearerToken);
        }
        $request->setBodyParams(is_array($bodyParams) ? $bodyParams : []);

        $response = Yii::$app->response;
        $response->clear();
        $response->statusCode = 200;

        $module = Yii::$app->getModule('v1');
        $controller = new $controllerClass($controllerId, $module);

        try {
            $result = $controller->runAction($actionId, $actionParams);
            $response->data = $this->normalizePayload($result);
        } catch (HttpException $e) {
            $response->statusCode = $e->statusCode;
            $response->data = ['message' => $e->getMessage()];
            $response->trigger(Response::EVENT_BEFORE_SEND);
        }

        return [$response->statusCode, (array) $response->data];
    }
}
