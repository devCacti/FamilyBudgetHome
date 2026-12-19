<?php

namespace common\models;

use common\models\User;

use Yii;

/**
 * This is the model class for table "bolsa".
 *
 * @property int $id
 * @property int $id_familia
 * @property string $nome
 * @property float $valor_alocado
 * @property int $acesso_global
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property Despesa[] $despesas
 * @property Familia $familia
 * @property User[] $users
 */
class Bolsa extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'bolsa';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['deleted_at'], 'default', 'value' => null],
            [['updated_at'], 'default', 'value' => 0],
            [['id_familia', 'nome', 'valor_alocado'], 'required'],
            [['id_familia', 'acesso_global', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['valor_alocado'], 'number'],
            [['nome'], 'string', 'max' => 255],
            [['id_familia'], 'exist', 'skipOnError' => true, 'targetClass' => Familia::class, 'targetAttribute' => ['id_familia' => 'id']],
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
            'nome' => 'Nome',
            'valor_alocado' => 'Valor Alocado',
            'acesso_global' => 'Acesso Global',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Gets query for [[Despesas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getDespesas()
    {
        return $this->hasMany(Despesa::class, ['id_bolsa' => 'id']);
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
     * Gets query for [[Users]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsers()
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('bolsa_user', ['bolsa_id' => 'id']);
    }

}
