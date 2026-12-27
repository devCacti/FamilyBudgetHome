<?php

namespace common\components;

use Yii;

class FamiliaRole
{
    const PENDING = 'pending';
    const MEMBER = 'member';
    const LEADER = 'lider';

    public static function set(int $userId, string $roleName) {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($roleName);

        // Revogar todos os papéis existentes do utilizador antes de atribuir o novo papel
        foreach ([self::PENDING, self::MEMBER, self::LEADER] as $name) {
            // Se o papel atual do utilizador for diferente do papel que queremos atribuir e o utilizador já tiver esse papel, revogá-lo
            if ($name !== $roleName && $auth->getAssignment($name, $userId) !== null) {
                $auth->revoke($auth->getRole($name), $userId);
            }
        }

        // Atribuir o novo papel ao utilizador
        if ($auth->getAssignment($roleName, $userId) === null) {
            $auth->assign($role, $userId);
        }
    }

    public static function get(int $userId): ?string {
        $auth = Yii::$app->authManager;

        foreach ([self::PENDING, self::MEMBER, self::LEADER] as $name) {
            if ($auth->getAssignment($name, $userId) !== null) {
                return $name;
            }
        }

        return null; // Se o utilizador não tiver nenhum papel atribuído
    }
}