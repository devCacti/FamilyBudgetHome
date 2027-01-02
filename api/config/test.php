<?php

declare(strict_types=1);

return [
    'id' => 'app-api-tests',
    'components' => [
        'db' => [
            'class' => \yii\db\Connection::class,
            'dsn' => 'sqlite:' . dirname(__DIR__) . '/runtime/api_test.sqlite',
            'username' => null,
            'password' => null,
            'charset' => 'utf8',
            'on afterOpen' => function ($event) {
                if ($event->sender->driverName === 'sqlite') {
                    $event->sender->createCommand('PRAGMA foreign_keys = ON')->execute();
                }
            },
        ],
        'urlManager' => [
            'showScriptName' => true,
        ],
        'request' => [
            'cookieValidationKey' => 'test-api-key',
        ],
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'viewPath' => '@common/mail',
            'useFileTransport' => true,
            'messageClass' => \yii\symfonymailer\Message::class,
        ],
        'security' => [
            'passwordHashCost' => 4,
        ],
    ],
    'params' => [
        'mqtt' => [
            'enabled' => false,
            'captureInMemory' => true,
        ],
    ],
];
