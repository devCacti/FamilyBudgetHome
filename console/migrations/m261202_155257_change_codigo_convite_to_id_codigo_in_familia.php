<?php

use yii\db\Migration;

class m261202_155257_change_codigo_convite_to_id_codigo_in_familia extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Criar a nova coluna 'id_codigo' na tabela 'familia'
        $this->addColumn('familia', 'id_codigo', $this->integer()->null()->after('id'));

        // Copiar os valores da coluna 'codigo_convite' para a nova tabela 'codigo'
        $this->execute("
            INSERT INTO {{%codigo}} (codigo)
            SELECT DISTINCT codigo_convite FROM {{%familia}}
            WHERE codigo_convite IS NOT NULL
        ");

        // Ligar cada família ao seu respectivo código na tabela 'codigo'
        $this->execute("
            UPDATE {{%familia}} f
            JOIN {{%codigo}} c ON f.codigo_convite = c.codigo
            SET f.id_codigo = c.id
        ");

        // Índice e chave estrangeira para a nova coluna 'id_codigo'
        $this->createIndex('idx-familia-id_codigo', 'familia', 'id_codigo');
        $this->addForeignKey(
            'fk-familia-id_codigo',
            '{{%familia}}', 'id_codigo', 
            '{{%codigo}}', 'id', 
            'SET NULL', // Se o código for apagado, a família não terá um código associado
            'CASCADE'
        );

        // Remover a coluna antiga 'codigo_convite'
        $this->dropColumn('familia', 'codigo_convite');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Adicionar novamente a coluna 'codigo_convite'
        $this->addColumn('familia', 'codigo_convite', $this->string(10)->notNull()->unique()->after('nome'));

        // Copiar os valores da tabela 'codigo' de volta para a coluna 'codigo_convite'
        $this->execute("
            UPDATE {{%familia}} f
            JOIN {{%codigo}} c ON f.id_codigo = c.id
            SET f.codigo_convite = c.codigo
        ");

        // Remover a chave estrangeira e o índice da coluna 'id_codigo'
        $this->dropForeignKey('fk-familia-id_codigo', '{{%familia}}');
        $this->dropIndex('idx-familia-id_codigo', '{{%familia}}');

        // Remover a coluna 'id_codigo'
        $this->dropColumn('familia', 'id_codigo');
    }
}
