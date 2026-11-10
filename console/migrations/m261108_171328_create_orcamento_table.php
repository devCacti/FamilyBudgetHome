<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%orcamento}}`.
 */
class m261108_171328_create_orcamento_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%orcamento}}', [
            'id' => $this->primaryKey(),
            'id_familia' => $this->integer()->notNull(),
            'mes' => $this->integer()->notNull()->check('mes >= 1 AND mes <= 12'),
            'ano' => $this->integer()->notNull(),
            'created_at' => $this->integer()->defaultExpression('(UNIX_TIMESTAMP())'),
            'updated_at' => $this->integer()->defaultExpression('(UNIX_TIMESTAMP())'),
            'deleted_at' => $this->integer()->null()
        ]);

        // Fazer com que o orçamento seja único por família, mês e ano
        $this->createIndex(
            'idx-unique-orcamento-familia-mes-ano',
            '{{%orcamento}}',
            ['id_familia', 'mes', 'ano'],
            true // <- true para criar um índice único
        );

        // Adicionar a chave estrangeira para a tabela familia
        $this->addForeignKey(
            'fk-orcamento-familia',
            '{{%orcamento}}',
            'id_familia',
            '{{%familia}}',
            'id',
            'CASCADE', // <- Se a família for eliminada, todos os orçamentos associados também serão
            'CASCADE' // <- Atualizar o ID caso o ID da família seja atualizado
        );

        // Atualizar o campo updated_at sempre que o registro for atualizado
        $this->execute('
        CREATE TRIGGER update_orcamento_timestamp
        BEFORE UPDATE ON {{%orcamento}}
        FOR EACH ROW
        SET NEW.updated_at = UNIX_TIMESTAMP();
        ');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->execute('DROP TRIGGER IF EXISTS update_orcamento_timestamp');

        $this->dropForeignKey(
            'fk-orcamento-id_familia',
            '{{%orcamento}}'
        );

        $this->dropIndex(
            'idx-unique-orcamento-familia-mes-ano',
            '{{%orcamento}}'
        );

        $this->dropTable('{{%orcamento}}');
    }
}
