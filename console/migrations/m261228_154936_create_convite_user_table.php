<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%convite_user}}`.
 */
class m261228_154936_create_convite_user_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%convite_user}}', [
            'id' => $this->primaryKey(),
            'id_convite' => $this->integer()->notNull(),
            'id_user' => $this->integer()->notNull(),
            'usado_em' => $this->integer()->defaultValue(null),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
        ]);

        $this->addForeignKey(
            'fk-convite_user-id_convite',
            '{{%convite_user}}',
            'id_convite',
            '{{%convite}}',
            'id', 
            'CASCADE' // Com Cascade, se o convite for eliminado, o convite_user também será eliminado
        );

        $this->addForeignKey(
            'fk-convite_user-id_user',
            '{{%convite_user}}',
            'id_user',
            '{{%user}}',
            'id', 
            'CASCADE' // Com Cascade, se o usuário for eliminado, o convite_user também será eliminado
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-convite_user-id_convite', '{{%convite_user}}');
        $this->dropForeignKey('fk-convite_user-id_user', '{{%convite_user}}');
        $this->dropTable('{{%convite_user}}');
    }
}
