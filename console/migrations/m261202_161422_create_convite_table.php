<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%convite}}`.
 */
class m261202_161422_create_convite_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Criar a tabela 'convite' com as colunas necessárias
        $this->createTable('{{%convite}}', [
            'id' => $this->primaryKey(),
            'id_familia' => $this->integer()->notNull()->unique(),
            'id_codigo' => $this->integer()->notNull(),
            'limite_uso' => $this->integer()->null(),
            'vezes_usadas' => $this->integer()->notNull()->defaultValue(0),
            'created_at' => $this->integer()->notNull()->defaultExpression('(UNIX_TIMESTAMP())'),
            'updated_at' => $this->integer()->notNull()->defaultExpression('(UNIX_TIMESTAMP())'),
            'expires_at' => $this->integer()->null(),
        ]);

        // Adicionar chave estrangeira para a tabela 'familia'
        $this->addForeignKey(
            'fk-convite-id_familia',
            '{{%convite}}', 'id_familia',
            '{{%familia}}', 'id',
            'CASCADE', // Se a família for apagada, apagar também os convites associados
            'CASCADE'
        );

        // Adicionar chave estrangeira para a tabela 'codigo'
        $this->addForeignKey(
            'fk-convite-id_codigo',
            '{{%convite}}', 'id_codigo',
            '{{%codigo}}', 'id',
            'CASCADE', // Se o código for apagado, apagar também os convites associados
            'CASCADE'
        );

        // Adicionar índice único para garantir que cada família tem apenas um convite ativo
        $this->createIndex(
            'idx-convite-id_familia',
            '{{%convite}}', 'id_familia',
            true // Único
        );

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Remover indices
        $this->dropIndex('idx-convite-id_familia', '{{%convite}}');

        // Remover chaves estrangeiras
        $this->dropForeignKey('fk-convite-id_familia', '{{%convite}}');
        $this->dropForeignKey('fk-convite-id_codigo', '{{%convite}}');
        
        // Remover a tabela 'convite'
        $this->dropTable('{{%convite}}');
    }
}
