<?php

declare(strict_types=1);

namespace api\tests\Unit\Controllers;

use Yii;
use yii\web\Request;

final class UrlRoutingTest extends ApiControllerTestCase
{
    /**
     * Valida que TODOS os endpoints documentados resolvem realmente no urlManager (api/config/main.php)
     * para o controller/action e parâmetros exatos, evitando 404 por rotas em falta.
     */
    public function testAllDocumentedV1EndpointsResolveInUrlManager(): void
    {
        $cases = [
            // Auth
            ['POST', 'v1/auth/signup', 'v1/auth/signup', []],
            ['POST', 'v1/auth/login', 'v1/auth/login', []],
            ['GET', 'v1/auth/me', 'v1/auth/me', []],

            // Familia
            ['POST', 'v1/familia/create', 'v1/familia/create', []],
            ['GET', 'v1/familia/10', 'v1/familia/view', ['id' => '10']],
            ['GET', 'v1/familia/my-familia', 'v1/familia/my-familia', []],
            ['POST', 'v1/familia/join/AB12CD', 'v1/familia/join', ['id' => 'AB12CD']],
            ['PUT', 'v1/familia/10', 'v1/familia/update', ['id' => '10']],
            ['DELETE', 'v1/familia/10/leave', 'v1/familia/leave', ['id' => '10']],
            ['DELETE', 'v1/familia/10', 'v1/familia/delete', ['id' => '10']],

            // Orcamento
            ['GET', 'v1/familia/10/orcamentos', 'v1/orcamento/view', ['familiaId' => '10']],
            ['GET', 'v1/familia/10/orcamentos/20', 'v1/orcamento/view-orcamento', ['familiaId' => '10', 'orcamentoId' => '20']],
            ['POST', 'v1/familia/10/orcamentos', 'v1/orcamento/create', ['familiaId' => '10']],

            // Rendimento
            ['GET', 'v1/familia/10/orcamentos/20/rendimentos', 'v1/rendimento/view', ['familiaId' => '10', 'orcamentoId' => '20']],
            ['GET', 'v1/familia/10/orcamentos/20/rendimentos/30', 'v1/rendimento/view-rendimento', ['familiaId' => '10', 'orcamentoId' => '20', 'rendimentoId' => '30']],
            ['POST', 'v1/familia/10/orcamentos/20/rendimentos', 'v1/rendimento/create', ['familiaId' => '10', 'orcamentoId' => '20']],
            ['PUT', 'v1/familia/10/orcamentos/20/rendimentos/30', 'v1/rendimento/update', ['familiaId' => '10', 'orcamentoId' => '20', 'rendimentoId' => '30']],
            ['PATCH', 'v1/familia/10/orcamentos/20/rendimentos/30', 'v1/rendimento/patch', ['familiaId' => '10', 'orcamentoId' => '20', 'rendimentoId' => '30']],
            ['DELETE', 'v1/familia/10/orcamentos/20/rendimentos/30', 'v1/rendimento/delete', ['familiaId' => '10', 'orcamentoId' => '20', 'rendimentoId' => '30']],

            // Bolsa
            ['GET', 'v1/familia/10/orcamentos/20/bolsas', 'v1/bolsa/view', ['familiaId' => '10', 'orcamentoId' => '20']],
            ['GET', 'v1/familia/10/orcamentos/20/bolsas/40', 'v1/bolsa/view-bolsa', ['familiaId' => '10', 'orcamentoId' => '20', 'bolsaId' => '40']],
            ['POST', 'v1/familia/10/orcamentos/20/bolsas', 'v1/bolsa/create', ['familiaId' => '10', 'orcamentoId' => '20']],
            ['PUT', 'v1/familia/10/orcamentos/20/bolsas/40', 'v1/bolsa/update', ['familiaId' => '10', 'orcamentoId' => '20', 'bolsaId' => '40']],
            ['PATCH', 'v1/familia/10/orcamentos/20/bolsas/40', 'v1/bolsa/patch', ['familiaId' => '10', 'orcamentoId' => '20', 'bolsaId' => '40']],
            ['DELETE', 'v1/familia/10/orcamentos/20/bolsas/40', 'v1/bolsa/delete', ['familiaId' => '10', 'orcamentoId' => '20', 'bolsaId' => '40']],

            // Despesa
            ['GET', 'v1/familia/10/orcamentos/20/bolsas/40/despesas', 'v1/despesa/view', ['familiaId' => '10', 'orcamentoId' => '20', 'bolsaId' => '40']],
            ['POST', 'v1/familia/10/orcamentos/20/bolsas/40/despesas', 'v1/despesa/create', ['familiaId' => '10', 'orcamentoId' => '20', 'bolsaId' => '40']],
            ['PUT', 'v1/familia/10/orcamentos/20/bolsas/40/despesas/50', 'v1/despesa/update', ['familiaId' => '10', 'orcamentoId' => '20', 'bolsaId' => '40', 'despesaId' => '50']],
            ['PATCH', 'v1/familia/10/orcamentos/20/bolsas/40/despesas/50', 'v1/despesa/patch', ['familiaId' => '10', 'orcamentoId' => '20', 'bolsaId' => '40', 'despesaId' => '50']],
            ['DELETE', 'v1/familia/10/orcamentos/20/bolsas/40/despesas/50', 'v1/despesa/delete', ['familiaId' => '10', 'orcamentoId' => '20', 'bolsaId' => '40', 'despesaId' => '50']],
        ];

        foreach ($cases as [$method, $pathInfo, $expectedRoute, $expectedParams]) {
            $_SERVER['REQUEST_METHOD'] = $method;
            $request = new Request();
            $request->setPathInfo($pathInfo);

            $parsed = Yii::$app->urlManager->parseRequest($request);
            $this->assertNotFalse($parsed, "Route failed to resolve for {$method} /{$pathInfo}");
            $this->assertEquals($expectedRoute, $parsed[0], "Wrong route for {$method} /{$pathInfo}");
            $this->assertEquals($expectedParams, $parsed[1], "Wrong params for {$method} /{$pathInfo}");
        }
    }
}
