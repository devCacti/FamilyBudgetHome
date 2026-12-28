<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "membro_familia".
 *
 * @property int $id_familia
 * @property int $id_user
 * @property int $created_at
 * @property int $updated_at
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

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['created_at'], 'default', 'value' => time()],
            [['updated_at'], 'default', 'value' => time()],
            [['deleted_at'], 'default', 'value' => null],
            [['id_familia', 'id_user', 'created_at', 'updated_at'], 'required'],
            [['id_familia', 'id_user', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['id_familia', 'id_user'], 'unique', 'targetAttribute' => ['id_familia', 'id_user']],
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
            'id_familia' => 'Id Familia',
            'id_user' => 'Id User',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Checks if a user is a member of any active family.
     *
     * @param int $userId The ID of the user to check.
     * @return bool True if the user is a member of any active family, false otherwise.
     */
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

    /**
     * Checks if a user is a member of a specific family.
     *
     * @param int $userId The ID of the user to check.
     * @param int $familyId The ID of the family to check.
     * @return bool True if the user is a member of the specified family, false otherwise.
     */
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
