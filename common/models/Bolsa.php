<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "bolsa".
 *
 * @property int $id
 * @property int $id_orcamento
 * @property string $nome
 * @property float $valor_alocado
 * @property int $mensal
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property AtribuicaoBolsa[] $atribuicaoBolsas
 * @property Despesa[] $despesas
 * @property Orcamento $orcamento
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
            [['mensal'], 'default', 'value' => 1],
            [['id_orcamento', 'nome', 'valor_alocado', 'created_at', 'updated_at'], 'required'],
            [['id_orcamento', 'mensal', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['valor_alocado'], 'number'],
            [['nome'], 'string', 'max' => 255],
            [['id_orcamento'], 'exist', 'skipOnError' => true, 'targetClass' => Orcamento::class, 'targetAttribute' => ['id_orcamento' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'id_orcamento' => 'Id Orcamento',
            'nome' => 'Nome',
            'valor_alocado' => 'Valor Alocado',
            'mensal' => 'Mensal',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Gets query for [[AtribuicaoBolsas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAtribuicaoBolsas()
    {
        return $this->hasMany(AtribuicaoBolsa::class, ['id_bolsa' => 'id']);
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
     * Gets query for [[Orcamento]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrcamento()
    {
        return $this->hasOne(Orcamento::class, ['id' => 'id_orcamento']);
    }

    /**
     * Gets query for [[Users]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsers()
    {
        return $this->hasMany(User::class, ['id' => 'id_user'])->viaTable('atribuicao_bolsa', ['id_bolsa' => 'id'], function ($query) {
            $query->andWhere(['deleted_at' => null]); // Apenas usuários ativos
        });
    }

}
