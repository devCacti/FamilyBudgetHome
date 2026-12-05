<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%user_convite}}`.
 */
class m261202_163224_create_user_convite_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Criar a tabela 'user_convite' com as colunas necessárias
        $this->createTable('{{%user_convite}}', [
            'id_convite' => $this->integer()->notNull(),
            'id_user' => $this->integer()->notNull(),
        ]);

        // Adicionar chave primária composta
        $this->addPrimaryKey(
            'pk-user_convite',
            '{{%user_convite}}', 
            ['id_convite', 'id_user']
        );

        // Adicionar chave estrangeira para a tabela 'convite'
        $this->addForeignKey(
            'fk-user_convite-id_convite',
            '{{%user_convite}}', 'id_convite',
            '{{%convite}}', 'id',
            'CASCADE', // Se o convite for apagado, apagar também os registros associados
            'CASCADE'
        );

        // Adicionar chave estrangeira para a tabela 'user'
        $this->addForeignKey(
            'fk-user_convite-id_user',
            '{{%user_convite}}', 'id_user',
            '{{%user}}', 'id',
            'CASCADE', // Se o utilizador for apagado, apagar também os registros associados
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Remover chaves estrangeiras
        $this->dropForeignKey('fk-user_convite-id_convite', '{{%user_convite}}');
        $this->dropForeignKey('fk-user_convite-id_user', '{{%user_convite}}');

        // Remover a tabela 'user_convite'
        $this->dropTable('{{%user_convite}}');
    }
}
