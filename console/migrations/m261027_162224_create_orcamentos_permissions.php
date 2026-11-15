<?php

use yii\db\Migration;

class m261027_162224_create_orcamentos_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $auth = Yii::$app->authManager;
        
        // Permissões dos Orçamentos 
        $viewOrcamento = $auth->createPermission('viewOrcamento');
        $editOrcamento = $auth->createPermission('editOrcamento');

        // Adicionar permissões
        $auth->add($viewOrcamento);
        $auth->add($editOrcamento);

        // Atribuir permissões
        $lider = $auth->getRole("lider");
        
        $auth->addChild($lider, $viewOrcamento);
        $auth->addChild($lider, $editOrcamento);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;

        $auth->remove($auth->getPermission('viewOrcamento'));
        $auth->remove($auth->getPermission('editOrcamento'));
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261027_162224_create_orcamentos_permissions cannot be reverted.\n";

        return false;
    }
    */
}
