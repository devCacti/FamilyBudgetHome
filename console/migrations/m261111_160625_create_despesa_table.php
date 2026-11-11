<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%despesa}}`.
 */
class m261111_160625_create_despesa_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%despesa}}', [
            'id' => $this->primaryKey(),
            'id_user' => $this->integer()->notNull(),
            'id_bolsa' => $this->integer()->notNull(),
            'descricao' => $this->string(255)->notNull(),
            'valor' => $this->decimal(10, 2)->notNull(),
            'created_at' => $this->integer()->notNull()->defaultExpression('(UNIX_TIMESTAMP())'),
            'updated_at' => $this->integer()->notNull()->defaultExpression('(UNIX_TIMESTAMP())'),
            'deleted_at' => $this->integer()->null(),
        ]);

        // Foreign key for table `{{%user}}`
        $this->addForeignKey(
            'fk-despesa-user',
            '{{%despesa}}',
            'id_user',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // Foreign key for table `{{%bolsa}}`
        $this->addForeignKey(
            'fk-despesa-bolsa',
            '{{%despesa}}',
            'id_bolsa',
            '{{%bolsa}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // Atualizar o campo updated_at sempre que o registro for atualizado
        $this->execute('
        CREATE TRIGGER update_despesa_timestamp
        BEFORE UPDATE ON {{%despesa}}
        FOR EACH ROW
        SET NEW.updated_at = UNIX_TIMESTAMP();
        ');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        //Remover a trigger antes de dropar a tabela
        $this->execute('DROP TRIGGER IF EXISTS update_despesa_timestamp;');

        // Remover chave estrangeira à tabela user
        $this->dropForeignKey(
            'fk-despesa-user',
            '{{%despesa}}'
        );

        // Remover chave estrangeira à tabela bolsa
        $this->dropForeignKey(
            'fk-despesa-bolsa',
            '{{%despesa}}'
        );

        // Remover a tabela despesa
        $this->dropTable('{{%despesa}}');
    }
}
