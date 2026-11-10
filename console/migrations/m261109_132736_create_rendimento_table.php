<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%rendimento}}`.
 */
class m261109_132736_create_rendimento_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%rendimento}}', [
            'id' => $this->primaryKey(),
            'id_orcamento' => $this->integer()->notNull(),
            'nome' => $this->string(255)->notNull(),
            'valor' => $this->decimal(10, 2)->notNull(),
            'mensal' => $this->boolean()->notNull()->defaultValue(false),
            'id_rendimento_original' => $this->integer()->null(),
            'created_at' => $this->integer()->defaultExpression('(UNIX_TIMESTAMP())'),
            'updated_at' => $this->integer()->defaultExpression('(UNIX_TIMESTAMP())'),
            'deleted_at' => $this->integer()->null(),
        ]);

        // Foreign key for table `{{%orcamento}}`
        $this->addForeignKey(
            'fk-rendimento-orcamento',
            '{{%rendimento}}',
            'id_orcamento',
            '{{%orcamento}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // Foreign key for table `{{%rendimento}}` (original)
        $this->addForeignKey(
            'fk-rendimento-original',
            '{{%rendimento}}',
            'id_rendimento_original',
            '{{%rendimento}}',
            'id',
            'SET NULL',
            'CASCADE'
        );

        // Atualizar o campo updated_at sempre que o registro for atualizado
        $this->execute('
        CREATE TRIGGER update_rendimento_timestamp
        BEFORE UPDATE ON {{%rendimento}}
        FOR EACH ROW
        SET NEW.updated_at = UNIX_TIMESTAMP();
        ');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Remover trigger de atualização de timestamp
        $this->execute('DROP TRIGGER IF EXISTS update_rendimento_timestamp');

        // Remover chave estrangeira à tabela orcamento
        $this->dropForeignKey(
            'fk-rendimento-orcamento',
            '{{%rendimento}}'
        );

        // Remover chave estrangeira à tabela rendimento original
        $this->dropForeignKey(
            'fk-rendimento-original',
            '{{%rendimento}}'
        );

        // Remover tabela rendimento
        $this->dropTable('{{%rendimento}}');
    }
}
