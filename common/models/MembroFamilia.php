<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "membro_familia".
 *
 * @property int $id
 * @property int $id_familia
 * @property int $id_user
 * @property int $created_at
 * @property int|null $deleted_at
 *
 * @property Familia $familia
 * @property User $user
 */
class MembroFamilia extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'membro_familia';
    }

    public static function isUserMemberOfAnyActiveFamily(int $userId): bool
    {
        return static::find()
            ->innerJoinWith('familia')
            ->where([
                'membro_familia.id_user' => $userId,
                'membro_familia.deleted_at' => null,
                'familia.deleted_at' => null,
            ])
            ->exists();
    }

    public static function isUserMemberOfFamily(int $userId, int $familyId): bool
    {
        return static::find()
            ->where([
                'id_user' => $userId,
                'id_familia' => $familyId,
                'deleted_at' => null,
            ])
            ->exists();
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['deleted_at'], 'default', 'value' => null],
            [['created_at'], 'default', 'value' => 0],
            [['id_familia', 'id_user'], 'required'],
            [['id_familia', 'id_user', 'created_at', 'deleted_at'], 'integer'],
            [['id_familia'], 'exist', 'skipOnError' => true, 'targetClass' => Familia::class, 'targetAttribute' => ['id_familia' => 'id']],
            [['id_user'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['id_user' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'id_familia' => 'Id Familia',
            'id_user' => 'Id User',
            'created_at' => 'Created At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Gets query for [[Familia]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFamilia()
    {
        return $this->hasOne(Familia::class, ['id' => 'id_familia']);
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'id_user']);
    }

}
