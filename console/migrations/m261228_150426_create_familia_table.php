<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%familia}}`.
 */
class m261228_150426_create_familia_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%familia}}', [
            'id' => $this->primaryKey(),
            'nome' => $this->string()->notNull(),
            'id_codigo' => $this->integer()->null(),

            // Configurações da família
            'permitir_exceder_orcamento' => $this->boolean()->defaultValue(true),
            'permitir_exceder_bolsa' => $this->boolean()->defaultValue(true),

            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
        ]);

        $this->addForeignKey(
            'fk-familia-id_codigo',
            '{{%familia}}',
            'id_codigo',
            '{{%codigo}}',
            'id', 
            // Sem Cascade, se o código for eliminado, o campo só fica nulo.
            'SET NULL'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-familia-id_codigo', '{{%familia}}');
        $this->dropTable('{{%familia}}');
    }
}
