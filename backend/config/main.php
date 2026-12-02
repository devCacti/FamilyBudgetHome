<?php

$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-backend',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'backend\controllers',
    'bootstrap' => ['log'],
    'modules' => [
        'api' => [
            'class' => 'backend\modules\api\ModuleAPI',
        ]
    ],
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-backend',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'user' => [
            'identityClass' => \common\models\User::class,
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => '_identity-backend', 'httpOnly' => true],
        ],
        'session' => [
            // this is the name of the session cookie used for login on the backend
            'name' => 'advanced-backend',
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
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                // Regras para os endpoints da API
                'POST api/auth/signup' => 'api/auth/signup',
                'POST api/auth/login' => 'api/auth/login',

                // Regra geral para qualquer endpoint da API que siga o padrão: /api/<controller>/<action>/<id>
                // Ex: POST api/familia/join/67SIXSEVEN
                'POST api/<controller:[\w-]+>/<action:[\w-]+>/<id:\w+>' => 'api/<controller>/<action>',

                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => ['api/familia', 'api/auth'],
                    'pluralize' => false, // Para evitar que se meta um "s" no final do controller, fica no singular cada controller
                ],
            ],
        ],
    ],
    'params' => $params,
    'as access' => [
        'class' => \yii\filters\AccessControl::class,
        'except' => ['api/*'],
        'rules' => [
            [
                'controllers' => ['site'],
                'actions' => ['login', 'error'],
                'allow' => true,
            ],
            [
                'controllers' => ['site'],
                'actions' => ['logout'],
                'allow' => true,
                'roles' => ['@'],
            ],
            [
                'allow' => true,
                'roles' => ['admin'],
            ],
        ],
    ],
];
