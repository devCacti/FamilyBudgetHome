<?php

$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-api',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'api\controllers',
    'bootstrap' => ['log'],
    'modules' => [
        'v1' => [
            'class' => 'api\modules\v1\Module',
        ],
    ],
    'components' => [
        'request' => [
            'baseUrl' => '/FamilyBudgetHome/api',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'response' => [
            'format' => yii\web\Response::FORMAT_JSON,
            'on beforeSend' => function ($event) {
                $response = $event->sender;

                if ($response->isSuccessful) {
                    return;
                }

                $data = $response->data;
                if (
                    is_array($data)
                    && array_key_exists('status', $data)
                    && array_key_exists('message', $data)
                    && array_key_exists('data', $data)
                ) {
                    return;
                }

                $defaultMessages = [
                    400 => 'Pedido inválido.',
                    401 => 'Não autenticado. Token em falta ou inválido.',
                    403 => 'Acesso negado. Não tem permissões para realizar esta ação.',
                    404 => 'Recurso não encontrado.',
                    405 => 'Método HTTP não permitido.',
                    422 => 'Dados inválidos.',
                    500 => 'Erro interno do servidor.',
                ];

                $statusCode = $response->statusCode;
                $message = (is_array($data) && !empty($data['message']))
                    ? $data['message']
                    : ($defaultMessages[$statusCode] ?? 'Ocorreu um erro ao processar o pedido.');

                $response->data = [
                    'status' => 'error',
                    'message' => $message,
                    'data' => null,
                ];
            },
        ],
        'user' => [
            'identityClass' => \common\models\User::class,
            'enableSession' => false,
            'enableAutoLogin' => false,
            'loginUrl' => null,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                // Estas regras só servem para mudar como a rota é construída e lida, não para configurar a existência de controllers ou actions.
                'DELETE v1/familia/<id:\d+>/leave' => 'v1/familia/leave',

                // Regras do OrcamentoController
                'GET v1/familia/<familiaId:\d+>/orcamentos' => 'v1/orcamento/view',
                'GET v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>' => 'v1/orcamento/view-orcamento',
                'POST v1/familia/<familiaId:\d+>/orcamentos' => 'v1/orcamento/create',
                

                // Regras do RendimentoController
                'GET v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/rendimentos' => 'v1/rendimento/view',
                'GET v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/rendimentos/<rendimentoId:\d+>' => 'v1/rendimento/view-rendimento',
                'POST v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/rendimentos' => 'v1/rendimento/create',
                'PUT v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/rendimentos/<rendimentoId:\d+>' => 'v1/rendimento/update',
                'PATCH v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/rendimentos/<rendimentoId:\d+>' => 'v1/rendimento/patch',
                'DELETE v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/rendimentos/<rendimentoId:\d+>' => 'v1/rendimento/delete',

                // Regras do BolsaController
                'GET v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas' => 'v1/bolsa/view',
                'GET v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas/<bolsaId:\d+>' => 'v1/bolsa/view-bolsa',
                'POST v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas' => 'v1/bolsa/create',
                'PUT v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas/<bolsaId:\d+>' => 'v1/bolsa/update',
                'PATCH v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas/<bolsaId:\d+>' => 'v1/bolsa/patch',
                'DELETE v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas/<bolsaId:\d+>' => 'v1/bolsa/delete',

                // Regras do DespesaController
                'GET v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas/<bolsaId:\d+>/despesas' => 'v1/despesa/view',
                'POST v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas/<bolsaId:\d+>/despesas' => 'v1/despesa/create',
                'PUT v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas/<bolsaId:\d+>/despesas/<despesaId:\d+>' => 'v1/despesa/update',
                'PATCH v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas/<bolsaId:\d+>/despesas/<despesaId:\d+>' => 'v1/despesa/patch',
                'DELETE v1/familia/<familiaId:\d+>/orcamentos/<orcamentoId:\d+>/bolsas/<bolsaId:\d+>/despesas/<despesaId:\d+>' => 'v1/despesa/delete',


                // Regras Genéricas para qualquer controller e action com um parâmetro id
                // Ex: POST v1/familia/join/67SIXSEVEN //! ESTA REGRA EM ESPECÍFICO TEM DE ESTAR NO FIM
                'POST v1/<controller:[\w-]+>/<action:[\w-]+>/<id:\w+>' => 'v1/<controller>/<action>',

                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => ['v1/familia','v1/orcamento' , 'v1/auth'],
                    'pluralize' => false,
                ],
            ],
        ],
    ],
    'params' => $params,
];