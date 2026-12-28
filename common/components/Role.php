<?php

namespace common\components;

use Yii;

// Enum for roles
class Role {
    const Admin = 'admin';
    const Owner = 'owner';
    const Leader = 'leader';
    const Member = 'member';
    const Pending = 'pending';

    /** Gets all roles.
     * @return array An array of all roles.
     */
    public static function getAllRoles() {
        return [
            self::Admin,
            self::Owner,
            self::Leader,
            self::Member,
            self::Pending
        ];
    }

    /**
     * Sets the role for a user.
     *
     * @param int $userId The ID of the user to set the role for.
     * @param string $role The role to set.
     */
    public static function set($userId, $role) {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($role);

        // Revogar todos os papéis existentes do utilizador antes de atribuir o novo papel
        foreach ([self::Pending, self::Member, self::Leader, self::Owner, self::Admin] as $name) {
            // Se o papel atual do utilizador for diferente do papel que queremos atribuir e o utilizador já tiver esse papel, revogá-lo
            if ($name !== $role->name && $auth->getAssignment($name, $userId) !== null) {
                $auth->revoke($auth->getRole($name), $userId);
            }
        }

        // Atribuir o novo papel ao utilizador
        if ($auth->getAssignment($role->name, $userId) === null) {
            $auth->assign($role, $userId);
        }
    }

    /**
     * Sets the role for multiple users.
     *
     * @param array $userIds The IDs of the users to set the role for.
     * @param string $role The role to set.
     */
    public static function setAll($userIds, $role) {
        foreach ($userIds as $userId) {
            self::set($userId, $role);
        }
    }

    public static function get($userId) {
        $auth = Yii::$app->authManager;

        foreach ([self::Pending, self::Member, self::Leader, self::Owner, self::Admin] as $name) {
            if ($auth->getAssignment($name, $userId) !== null) {
                return $name;
            }
        }

        return null; // Se o utilizador não tiver nenhum papel atribuído
    }
}