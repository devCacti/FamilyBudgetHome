<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%familia}}`.
 */
class m261108_161428_create_familia_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%familia}}', [
            'id' => $this->primaryKey(),
            'nome' => $this->string(255)->notNull(),
            'codigo_convite' => $this->string(10)->notNull()->unique(),
            'created_at' => $this->integer()->defaultExpression('(UNIX_TIMESTAMP())'),
            'updated_at' => $this->integer()->defaultExpression('(UNIX_TIMESTAMP())'),
            'deleted_at' => $this->integer()->null(),
        ]);

        $this->execute('
        CREATE TRIGGER update_familia_timestamp
        BEFORE UPDATE ON {{%familia}}
        FOR EACH ROW
        SET NEW.updated_at = UNIX_TIMESTAMP();
        ');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->execute('DROP TRIGGER IF EXISTS update_familia_timestamp;');
        $this->dropTable('{{%familia}}');
    }
}
