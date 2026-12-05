<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%membro_familia}}`.
 */
class m261202_132138_create_membro_familia_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Criar a tabela membro_familia
        $this->createTable('{{%membro_familia}}', [
            'id' => $this->primaryKey(),
            'id_familia' => $this->integer()->notNull(),
            'id_user' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull()->defaultExpression('(UNIX_TIMESTAMP())'),
            'deleted_at' => $this->integer()->null(),
        ]);

        // Adicionar chave estrangeira para a tabela familia
        $this->addForeignKey(
            'fk-membro_familia-familia',
            '{{%membro_familia}}',
            'id_familia',
            '{{%familia}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // Adicionar chave estrangeira para a tabela user
        $this->addForeignKey(
            'fk-membro_familia-user',
            '{{%membro_familia}}',
            'id_user',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Remover a chave estrangeira para a tabela familia
        $this->dropForeignKey(
            'fk-membro_familia-familia',
            '{{%membro_familia}}'
        );

        // Remover a chave estrangeira para a tabela user
        $this->dropForeignKey(
            'fk-membro_familia-user',
            '{{%membro_familia}}'
        );
        
        // Remover a tabela membro_familia
        $this->dropTable('{{%membro_familia}}');
    }
}
