<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%membro_familia}}`.
 */
class m261228_153115_create_membro_familia_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Primary key conjunta para id_familia e id_user
        $this->createTable('{{%membro_familia}}', [
            'id_familia' => $this->integer()->notNull(),
            'id_user' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
            'PRIMARY KEY(id_familia, id_user)',
        ]);

        // Adicionar chave estrangeira para a tabela familia
        $this->addForeignKey(
            'fk-membro_familia-id_familia',
            '{{%membro_familia}}',
            'id_familia',
            '{{%familia}}',
            'id',
            'CASCADE' // Com Cascade, se a família for eliminada, o membro da família também será eliminado
        );

        // Adicionar chave estrangeira para a tabela user
        $this->addForeignKey(
            'fk-membro_familia-id_user',
            '{{%membro_familia}}',
            'id_user',
            '{{%user}}',
            'id',
            'CASCADE' // Com Cascade, se o usuário for eliminado, o membro da família também será eliminado
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-membro_familia-id_familia', '{{%membro_familia}}');
        $this->dropForeignKey('fk-membro_familia-id_user', '{{%membro_familia}}');
        $this->dropTable('{{%membro_familia}}');
    }
}
