<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "familia".
 *
 * @property int $id
 * @property string $nome
 * @property string $codigo_convite
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $deleted_at
 *
 * @property Bolsa[] $bolsas
 * @property Orcamento[] $orcamentos
 */
class Familia extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'familia';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['deleted_at'], 'default', 'value' => null],
            [['updated_at'], 'default', 'value' => 0],
            [['nome', 'codigo_convite'], 'required'],
            [['created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['nome'], 'string', 'max' => 255],
            [['codigo_convite'], 'string', 'max' => 10],
            [['codigo_convite'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nome' => 'Nome',
            'codigo_convite' => 'Codigo Convite',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Gets query for [[Bolsas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getBolsas()
    {
        return $this->hasMany(Bolsa::class, ['id_familia' => 'id']);
    }

    /**
     * Gets query for [[Orcamentos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrcamentos()
    {
        return $this->hasMany(Orcamento::class, ['id_familia' => 'id']);
    }

}
