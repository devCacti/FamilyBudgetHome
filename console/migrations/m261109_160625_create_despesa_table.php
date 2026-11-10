<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%despesa}}`.
 */
class m261109_160625_create_despesa_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%despesa}}', [
            'id' => $this->primaryKey(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%despesa}}');
    }
}
