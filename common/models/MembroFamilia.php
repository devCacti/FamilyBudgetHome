<?php

namespace common\models;

use yii\db\ActiveRecord;

class MembroFamilia extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%membro_familia}}';
    }

    public function rules()
    {
        return [
            [['id_familia', 'id_utilizador', 'data_adesao'], 'required'],
            [['id_familia', 'id_utilizador', 'data_adesao'], 'integer'],
        ];
    }
}