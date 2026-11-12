<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%bolsa_user}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%bolsa}}`
 * - `{{%user}}`
 */
class m261111_141441_create_junction_table_for_bolsa_and_user_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%bolsa_user}}', [
            'bolsa_id' => $this->integer(),
            'user_id' => $this->integer(),
            'PRIMARY KEY(bolsa_id, user_id)',
        ]);

        // creates index for column `bolsa_id`
        $this->createIndex(
            '{{%idx-bolsa_user-bolsa_id}}',
            '{{%bolsa_user}}',
            'bolsa_id'
        );

        // add foreign key for table `{{%bolsa}}`
        $this->addForeignKey(
            '{{%fk-bolsa_user-bolsa_id}}',
            '{{%bolsa_user}}',
            'bolsa_id',
            '{{%bolsa}}',
            'id',
            'CASCADE'
        );

        // creates index for column `user_id`
        $this->createIndex(
            '{{%idx-bolsa_user-user_id}}',
            '{{%bolsa_user}}',
            'user_id'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-bolsa_user-user_id}}',
            '{{%bolsa_user}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%bolsa}}`
        $this->dropForeignKey(
            '{{%fk-bolsa_user-bolsa_id}}',
            '{{%bolsa_user}}'
        );

        // drops index for column `bolsa_id`
        $this->dropIndex(
            '{{%idx-bolsa_user-bolsa_id}}',
            '{{%bolsa_user}}'
        );

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-bolsa_user-user_id}}',
            '{{%bolsa_user}}'
        );

        // drops index for column `user_id`
        $this->dropIndex(
            '{{%idx-bolsa_user-user_id}}',
            '{{%bolsa_user}}'
        );

        $this->dropTable('{{%bolsa_user}}');
    }
}
