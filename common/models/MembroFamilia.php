<?php

namespace common\models;

use yii\db\ActiveRecord;

class MembroFamilia extends ActiveRecord {
    /**
     * {@inheritDoc}
     */
    public static function className() {
        return 'membro_familia';
    }
}