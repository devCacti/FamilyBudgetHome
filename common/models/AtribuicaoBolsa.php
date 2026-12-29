<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "atribuicao_bolsa".
 *
 * @property int $id_bolsa
 * @property int $id_user
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property Bolsa $bolsa
 * @property User $user
 */
class AtribuicaoBolsa extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'atribuicao_bolsa';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['deleted_at'], 'default', 'value' => null],
            [['id_bolsa', 'id_user', 'created_at', 'updated_at'], 'required'],
            [['id_bolsa', 'id_user', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['id_bolsa', 'id_user'], 'unique', 'targetAttribute' => ['id_bolsa', 'id_user']],
            [['id_bolsa'], 'exist', 'skipOnError' => true, 'targetClass' => Bolsa::class, 'targetAttribute' => ['id_bolsa' => 'id']],
            [['id_user'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['id_user' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_bolsa' => 'Id Bolsa',
            'id_user' => 'Id User',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Gets query for [[Bolsa]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getBolsa()
    {
        return $this->hasOne(Bolsa::class, ['id' => 'id_bolsa']);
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
