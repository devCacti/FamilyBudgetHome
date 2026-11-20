<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "orcamento".
 *
 * @property int $id
 * @property int $id_familia
 * @property int $mes
 * @property int $ano
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $deleted_at
 *
 * @property Familia $familia
 * @property Rendimento[] $rendimentos
 */
class Orcamento extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'orcamento';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['deleted_at'], 'default', 'value' => null],
            [['updated_at'], 'default', 'value' => 0],
            [['id_familia', 'mes', 'ano'], 'required'],
            [['id_familia', 'mes', 'ano', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['id_familia', 'mes', 'ano'], 'unique', 'targetAttribute' => ['id_familia', 'mes', 'ano']],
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
            'mes' => 'Mes',
            'ano' => 'Ano',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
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
     * Gets query for [[Rendimentos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRendimentos()
    {
        return $this->hasMany(Rendimento::class, ['id_orcamento' => 'id']);
    }

}
