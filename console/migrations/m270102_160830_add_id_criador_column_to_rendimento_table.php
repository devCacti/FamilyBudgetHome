<?php

use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/**
 * Handles adding column `id_criador` to table `{{%rendimento}}`.
 */
class m270102_160830_add_id_criador_column_to_rendimento_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn(
            '{{%rendimento}}',
            'id_criador',
            $this->integer()->null()->after('id_orcamento')
        );

        // Preencher registos existentes sem criador com o owner da família (ou primeiro membro ativo)
        $orphans = (new Query())
            ->select(['r.id', 'o.id_familia'])
            ->from(['r' => '{{%rendimento}}'])
            ->innerJoin(['o' => '{{%orcamento}}'], 'o.id = r.id_orcamento')
            ->where(['r.id_criador' => null])
            ->all($this->db);

        foreach ($orphans as $row) {
            $creatorId = (new Query())
                ->select('mf.id_user')
                ->from(['mf' => '{{%membro_familia}}'])
                ->leftJoin(
                    ['aa' => '{{%auth_assignment}}'],
                    'aa.user_id = mf.id_user AND aa.item_name = :owner',
                    [':owner' => 'owner']
                )
                ->where(['mf.id_familia' => $row['id_familia'], 'mf.deleted_at' => null])
                ->orderBy([
                    new Expression('CASE WHEN aa.user_id IS NULL THEN 1 ELSE 0 END ASC'),
                    'mf.created_at' => SORT_ASC,
                ])
                ->scalar($this->db);

            if ($creatorId === false || $creatorId === null) {
                $creatorId = (new Query())
                    ->select('id')
                    ->from('{{%user}}')
                    ->orderBy(['id' => SORT_ASC])
                    ->scalar($this->db);
            }

            if ($creatorId !== false && $creatorId !== null) {
                $this->update(
                    '{{%rendimento}}',
                    ['id_criador' => (int) $creatorId],
                    ['id' => (int) $row['id']]
                );
            }
        }

        $this->alterColumn('{{%rendimento}}', 'id_criador', $this->integer()->notNull());

        // Adicionar chave estrangeira para a tabela user (criador do rendimento)
        $this->addForeignKey(
            'fk-rendimento-id_criador',
            '{{%rendimento}}',
            'id_criador',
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
        $this->dropForeignKey('fk-rendimento-id_criador', '{{%rendimento}}');
        $this->dropColumn('{{%rendimento}}', 'id_criador');
    }
}
