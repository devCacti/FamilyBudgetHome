<?php

namespace common\models;

use yii\db\ActiveRecord;

class Bolsa extends ActiveRecord {
    /**
     * {@inheritDoc}
     */
    public static function tableName() {
        return 'bolsas';
    }
}