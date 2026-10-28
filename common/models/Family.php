<?php

namespace common\models;

use yii\db\ActiveRecord;

class Family extends ActiveRecord {
    /**
     * {@inheritDoc}
     */
    public static function tableName() {
        return '{{%families}}';
    }

    /**
     * Verifica se o utilizador passado como parâmetro é o criador da família
     * @param int $userId
     * @return bool
     */
    public function isOwnedBy($userId) {
        return $this->userId == $userId;
    }

    /**
     * Verifica se o utilizador passado como parâmetro é membro da família
     * @param int $userId
     */
    public function isMemberOfFamily($userId) {
        return $this->getUsers()->where(['id' => $userId])->exists();
    }

    /**
     * Retorna todos os utilizadores que pertençam à família
     * @return \yii\db\ActiveQuery<User>
     */
    public function getUsers() {
        return $this->hasMany(User::class, ['id' => 'user_id'])
            ->viaTable('family_member', ['family_id' => 'id']);
    }
}