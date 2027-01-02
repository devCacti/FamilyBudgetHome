<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%bolsa}}`.
 */
class m261228_153357_create_bolsa_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%bolsa}}', [
            'id' => $this->primaryKey(),
            'id_orcamento' => $this->integer()->notNull(),
            'nome' => $this->string()->notNull(),
            'valor_alocado' => $this->float()->notNull(),
            'mensal' => $this->boolean()->notNull()->defaultValue(true),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
        ]);

        // Adicionar chave estrangeira para a tabela orcamento
        $this->addForeignKey(
            'fk-bolsa-id_orcamento',
            '{{%bolsa}}',
            'id_orcamento',
            '{{%orcamento}}',
            'id',
            'CASCADE' // Com Cascade, se o orçamento for eliminado, a bolsa também será eliminada
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-bolsa-id_orcamento', '{{%bolsa}}');
        $this->dropTable('{{%bolsa}}');
    }
}
