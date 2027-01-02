<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%despesa}}`.
 */
class m261228_154440_create_despesa_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%despesa}}', [
            'id' => $this->primaryKey(),
            'id_bolsa' => $this->integer()->notNull(),
            'id_criador' => $this->integer()->notNull(),
            'nome' => $this->string()->notNull(),
            'valor' => $this->float()->notNull(),
            'mensal' => $this->boolean()->notNull()->defaultValue(false),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
        ]);

        // Adicionar chave estrangeira para a tabela bolsa
        $this->addForeignKey(
            'fk-despesa-id_bolsa',
            '{{%despesa}}',
            'id_bolsa',
            '{{%bolsa}}',
            'id',
            'CASCADE' // Com Cascade, se a bolsa for eliminada, a despesa também será eliminada
        );

        // Adicionar chave estrangeira para a tabela user (criador da despesa)
        $this->addForeignKey(
            'fk-despesa-id_criador',
            '{{%despesa}}',
            'id_criador',
            '{{%user}}',
            'id',
            'CASCADE' // Com Cascade, se o usuário for eliminado, a despesa também será eliminada
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Remover chaves estrangeiras antes de eliminar a tabela
        $this->dropForeignKey('fk-despesa-id_bolsa', '{{%despesa}}');
        $this->dropForeignKey('fk-despesa-id_criador', '{{%despesa}}');
        $this->dropTable('{{%despesa}}');
    }
}
