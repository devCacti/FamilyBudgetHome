<?php

declare(strict_types=1);

return [
    'adminEmail' => 'admin@example.com',
    'supportEmail' => 'support@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
    'user.passwordResetTokenExpire' => 3600,
    'user.passwordMinLength' => 8,
    'mqtt' => [
        'enabled' => true,
        'host' => '127.0.0.1',
        'port' => 1883,
        'username' => null,
        'password' => null,
        'clientIdPrefix' => 'familybudgethome-api-',
        'connectTimeout' => 2,
        'qos' => 0,
        'captureInMemory' => false,
    ],
];
