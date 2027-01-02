<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "convite_user".
 *
 * @property int $id
 * @property int $id_convite
 * @property int $id_user
 * @property int|null $usado_em
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property Convite $convite
 * @property User $user
 */
class ConviteUser extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'convite_user';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['usado_em', 'deleted_at'], 'default', 'value' => null],
            [['id_convite', 'id_user', 'created_at', 'updated_at'], 'required'],
            [['id_convite', 'id_user', 'usado_em', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['id_convite'], 'exist', 'skipOnError' => true, 'targetClass' => Convite::class, 'targetAttribute' => ['id_convite' => 'id']],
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
            'id_convite' => 'Id Convite',
            'id_user' => 'Id User',
            'usado_em' => 'Usado Em',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Gets query for [[Convite]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getConvite()
    {
        return $this->hasOne(Convite::class, ['id' => 'id_convite']);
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
