<?php

namespace common\models;

use yii\db\ActiveRecord;

class Despesa extends ActiveRecord {
    /**
     * {@inheritDoc}
     */
    public static function tableName() {
        return 'despesas';
    }
}