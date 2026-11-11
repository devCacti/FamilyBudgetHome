<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;

class RbacController extends Controller
{
    public function actionAssign(string $role, string $username)
    {
        $auth = Yii::$app->authManager;
        $user = \common\models\User::findByUsername($username);

        if (!$user) {
            echo "User not found: $username\n";
            return 1;
        }

        $roleObj = $auth->getRole($role);
        if (!$roleObj) {
            echo "Role not found: $role\n";
            return 1;
        }

        $auth->assign($roleObj, $user->id);
        echo "Role '$role' assigned to user '$username'.\n";
        return 0;
    }
}