<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "despesa".
 *
 * @property int $id
 * @property int $id_bolsa
 * @property int $id_criador
 * @property string $nome
 * @property float $valor
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property Bolsa $bolsa
 * @property User $criador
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
            [['id_bolsa', 'id_criador', 'nome', 'valor', 'created_at', 'updated_at'], 'required'],
            [['id_bolsa', 'id_criador', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['valor'], 'number'],
            [['nome'], 'string', 'max' => 255],
            [['id_bolsa'], 'exist', 'skipOnError' => true, 'targetClass' => Bolsa::class, 'targetAttribute' => ['id_bolsa' => 'id']],
            [['id_criador'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['id_criador' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'id_bolsa' => 'Id Bolsa',
            'id_criador' => 'Id Criador',
            'nome' => 'Nome',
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
     * Gets query for [[Criador]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCriador()
    {
        return $this->hasOne(User::class, ['id' => 'id_criador']);
    }

}
