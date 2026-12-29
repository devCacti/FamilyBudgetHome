<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%atribuicao_bolsa}}`.
 */
class m261229_191019_create_atribuicao_bolsa_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%atribuicao_bolsa}}', [
            'id_bolsa' => $this->integer()->notNull(),
            'id_user' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
            // Chave primária composta
            'PRIMARY KEY(id_bolsa, id_user)',
        ]);

        // Adicionar chave estrangeira para a tabela bolsa
        $this->addForeignKey(
            'fk-atribuicao_bolsa-id_bolsa',
            '{{%atribuicao_bolsa}}',
            'id_bolsa',
            '{{%bolsa}}',
            'id',
            'CASCADE' // Com Cascade, se a bolsa for eliminada, a atribuição também será eliminada
        );

        // Adicionar chave estrangeira para a tabela user
        $this->addForeignKey(
            'fk-atribuicao_bolsa-id_user',
            '{{%atribuicao_bolsa}}',
            'id_user',
            '{{%user}}',
            'id',
            'CASCADE' // Com Cascade, se o utilizador for eliminado, a atribuição também será eliminada
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-atribuicao_bolsa-id_bolsa', '{{%atribuicao_bolsa}}');
        $this->dropForeignKey('fk-atribuicao_bolsa-id_user', '{{%atribuicao_bolsa}}');
        $this->dropTable('{{%atribuicao_bolsa}}');
    }
}
