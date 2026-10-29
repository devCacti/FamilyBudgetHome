<?php

namespace common\models;

use yii\db\ActiveRecord;

class Categoria extends ActiveRecord {
    /**
     * {@inheritDoc}
     */
    public static function tableName() {
        return 'categorias';
    }
}