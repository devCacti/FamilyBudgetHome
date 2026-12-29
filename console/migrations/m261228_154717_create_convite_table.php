<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%convite}}`.
 */
class m261228_154717_create_convite_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%convite}}', [
            'id' => $this->primaryKey(),
            'id_familia' => $this->integer()->notNull(),
            'id_codigo' => $this->integer()->defaultValue(null),
            'numero_usos' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'deleted_at' => $this->integer()->defaultValue(null),
        ]);

        $this->addForeignKey(
            'fk-convite-id_familia',
            '{{%convite}}',
            'id_familia',
            '{{%familia}}',
            'id', 
            'CASCADE' // Com Cascade, se a família for eliminada, o convite também será eliminado
        );

        $this->addForeignKey(
            'fk-convite-id_codigo',
            '{{%convite}}',
            'id_codigo',
            '{{%codigo}}',
            'id', 
            'SET NULL' // Com SET NULL, se o código for eliminado, o id_codigo do convite será definido como NULL
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-convite-id_familia', '{{%convite}}');
        $this->dropForeignKey('fk-convite-id_codigo', '{{%convite}}');
        $this->dropTable('{{%convite}}');
    }
}
