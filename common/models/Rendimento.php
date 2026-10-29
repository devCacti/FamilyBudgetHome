<?php

namespace common\models;

use yii\db\ActiveRecord;

class Rendimento extends ActiveRecord {
    /**
     * {@inheritDoc}
     */
    public static function tableName() {
        return 'redimentos';
    }
}