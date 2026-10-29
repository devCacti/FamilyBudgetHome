<?php

namespace common\models;

use yii\db\ActiveRecord;

class Orcamento extends ActiveRecord {
    /**
     * {@inheritDoc}
     */
    public static function tableName() {
        return 'orcamentos';
    }
}