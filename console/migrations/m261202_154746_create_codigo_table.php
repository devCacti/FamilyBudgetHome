<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%codigo}}`.
 */
class m261202_154746_create_codigo_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%codigo}}', [
            'id' => $this->primaryKey(),
            'codigo' => $this->string(10)->notNull()->unique(),
            'created_at' => $this->integer()->notNull()->defaultExpression('(UNIX_TIMESTAMP())'),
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
