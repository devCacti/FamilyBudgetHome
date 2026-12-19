<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%familia}}`.
 */
class m261127_142858_add_owner_column_to_familia_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->delete('{{%familia}}'); // Limpar a tabela antes de adicionar a coluna

        echo "Todos os dados da tabela família foram apagados.";

        $this->addColumn('{{%familia}}', 'owner_id', $this->integer()->notNull()->after('codigo_convite'));

        // Adicionar a chave estrangeira para a tabela "user"
        $this->addForeignKey(
            'fk-familia-owner_id',
            '{{%familia}}',
            'owner_id',
            '{{%user}}',
            'id',
            'RESTRICT' // O objetivo não é apagar as famílias inteiras apenas porque o utilizador que criou deixou de existir.
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Remover a chave estrangeira antes de remover a coluna
        $this->dropForeignKey('fk-familia-owner_id', '{{%familia}}');

        $this->dropColumn('{{%familia}}', 'owner_id');

        echo "Não foi possível adicionar a coluna 'owner_id'.";
    }
}
