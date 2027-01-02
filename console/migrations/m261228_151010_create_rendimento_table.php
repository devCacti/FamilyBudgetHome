<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%rendimento}}`.
 */
class m261228_151010_create_rendimento_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%rendimento}}', [
            'id' => $this->primaryKey(),
            'id_orcamento' => $this->integer()->notNull(),
            // Não tem chave estrangeira para não apagar rendimentos automaticamente. Poderia apagar uma história de rendimentos enorme
            'id_rendimento_original' => $this->integer()->defaultValue(null), // Copiado do orçamento do mes anterior
            'nome' => $this->string()->notNull(),
            'valor' => $this->float()->notNull(),
            'mensal' => $this->boolean()->notNull()->defaultValue(true),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
        ]);

        // Adicionar chave estrangeira para a tabela orcamento
        $this->addForeignKey(
            'fk-rendimento-id_orcamento',
            '{{%rendimento}}',
            'id_orcamento',
            '{{%orcamento}}',
            'id',
            'CASCADE' // Com Cascade, se o orçamento for eliminado, o rendimento também será eliminado
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-rendimento-id_orcamento', '{{%rendimento}}');
        $this->dropTable('{{%rendimento}}');
    }
}
