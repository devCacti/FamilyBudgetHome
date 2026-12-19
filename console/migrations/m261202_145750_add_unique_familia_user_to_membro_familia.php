<?php

use yii\db\Migration;

class m261202_145750_add_unique_familia_user_to_membro_familia extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Adicionar a restrição de unicidade na tabela membro_familia
        $this->createIndex(
            'idx-unique-membro-familia',
            'membro_familia',
            ['id_familia', 'id_user'],
            true // true indica que é uma restrição de unicidade
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Remover a restrição de unicidade na tabela membro_familia
        $this->dropIndex(
            'idx-unique-membro-familia',
            'membro_familia'
        );

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261202_145750_add_unique_familia_user_to_membro_familia cannot be reverted.\n";

        return false;
    }
    */
}
