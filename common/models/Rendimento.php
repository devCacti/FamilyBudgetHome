<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "rendimento".
 *
 * @property int $id
 * @property int $id_orcamento
 * @property int $id_criador
 * @property int|null $id_rendimento_original
 * @property string $nome
 * @property float $valor
 * @property int $mensal
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $deleted_at
 *
 * @property Orcamento $orcamento
 * @property User $criador
 * @property Rendimento $rendimentoOriginal
 * @property Rendimento[] $rendimentos
 */
class Rendimento extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'rendimento';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_rendimento_original', 'deleted_at'], 'default', 'value' => null],
            [['updated_at'], 'default', 'value' => 0],
            [['id_orcamento', 'id_criador', 'nome', 'valor'], 'required'],
            [['id_orcamento', 'id_criador', 'mensal', 'id_rendimento_original', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['valor'], 'number'],
            [['nome'], 'string', 'max' => 255],
            [['id_orcamento'], 'exist', 'skipOnError' => true, 'targetClass' => Orcamento::class, 'targetAttribute' => ['id_orcamento' => 'id']],
            [['id_criador'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['id_criador' => 'id']],
            [['id_rendimento_original'], 'exist', 'skipOnError' => true, 'targetClass' => Rendimento::class, 'targetAttribute' => ['id_rendimento_original' => 'id']],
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
            'id_criador' => 'Id Criador',
            'id_rendimento_original' => 'Id Rendimento Original',
            'nome' => 'Nome',
            'valor' => 'Valor',
            'mensal' => 'Mensal',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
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
     * Gets query for [[Criador]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCriador()
    {
        return $this->hasOne(User::class, ['id' => 'id_criador']);
    }

    /**
     * Gets query for [[RendimentoOriginal]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRendimentoOriginal()
    {
        return $this->hasOne(Rendimento::class, ['id' => 'id_rendimento_original'])
            ->andWhere(['deleted_at' => null]);
    }

    /**
     * Gets query for [[Rendimentos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRendimentos()
    {
        return $this->hasMany(Rendimento::class, ['id_rendimento_original' => 'id'])
            ->andWhere(['deleted_at' => null]);
    }

}
