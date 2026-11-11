<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%bolsa}}`.
 */
class m261111_134754_create_bolsa_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%bolsa}}', [
            'id' => $this->primaryKey(),
            'id_familia' => $this->integer()->notNull(),
            'nome' => $this->string(255)->notNull(),
            'valor_alocado' => $this->decimal(10, 2)->notNull(),
            'acesso_global' => $this->boolean()->notNull()->defaultValue(false),
            'created_at' => $this->integer()->notNull()->defaultExpression('(UNIX_TIMESTAMP())'),
            'updated_at' => $this->integer()->notNull()->defaultExpression('(UNIX_TIMESTAMP())'),
            'deleted_at' => $this->integer()->null(),
        ]);

        // Relaçaõ com a tabela `familia`
        $this->addForeignKey(
            'fk-bolsa-familia',
            '{{%bolsa}}',
            'id_familia',
            '{{%familia}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
        
        // Atualizar o campo updated_at sempre que o registro for atualizado
        $this->execute('
        CREATE TRIGGER update_bolsa_timestamp
        BEFORE UPDATE ON {{%bolsa}}
        FOR EACH ROW
        SET NEW.updated_at = UNIX_TIMESTAMP();
        ');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%bolsa}}');
    }
}
