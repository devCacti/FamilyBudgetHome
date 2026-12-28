<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%orcamento}}`.
 */
class m261228_150808_create_orcamento_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%orcamento}}', [
            'id' => $this->primaryKey(),
            'id_familia' => $this->integer()->notNull(),
            'mes' => $this->integer()->notNull(),
            'ano' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
        ]);

        // Adicionar chave estrangeira para a tabela familia
        $this->addForeignKey(
            'fk-orcamento-id_familia',
            '{{%orcamento}}',
            'id_familia',
            '{{%familia}}',
            'id',
            'CASCADE' // Com Cascade, se a família for eliminada, o orçamento também será eliminado
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-orcamento-id_familia', '{{%orcamento}}');
        $this->dropTable('{{%orcamento}}');
    }
}
