<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%codigo}}`.
 */
class m261228_150424_create_codigo_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%codigo}}', [
            'id' => $this->primaryKey(),
            'codigo' => $this->string()->notNull(),
            'descricao' => $this->string()->notNull(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%codigo}}');
    }
}
