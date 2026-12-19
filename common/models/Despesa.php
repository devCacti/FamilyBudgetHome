<?php

namespace common\models;

use common\models\User;

use Yii;

/**
 * This is the model class for table "despesa".
 *
 * @property int $id
 * @property int $id_user
 * @property int $id_bolsa
 * @property string $descricao
 * @property float $valor
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property Bolsa $bolsa
 * @property User $user
 */
class Despesa extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'despesa';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['deleted_at'], 'default', 'value' => null],
            [['updated_at'], 'default', 'value' => 0],
            [['id_user', 'id_bolsa', 'descricao', 'valor'], 'required'],
            [['id_user', 'id_bolsa', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['valor'], 'number'],
            [['descricao'], 'string', 'max' => 255],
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
            'id' => 'ID',
            'id_user' => 'Id User',
            'id_bolsa' => 'Id Bolsa',
            'descricao' => 'Descricao',
            'valor' => 'Valor',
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
