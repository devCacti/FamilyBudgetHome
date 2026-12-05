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
                'POST v1/auth/signup' => 'v1/auth/signup',
                'POST v1/auth/login' => 'v1/auth/login',

                // Ex: POST v1/familia/join/67SIXSEVEN
                'POST v1/<controller:[\w-]+>/<action:[\w-]+>/<id:\w+>' => 'v1/<controller>/<action>',

                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => ['v1/familia', 'v1/auth'],
                    'pluralize' => false,
                ],
            ],
        ],
    ],
    'params' => $params,
];