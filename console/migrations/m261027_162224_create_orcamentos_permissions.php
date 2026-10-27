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
        $viewOrcamentos = $auth->createPermission('viewOrcamentos');
        $editOrcamentos = $auth->createPermission('editOrcamentos');

        // Adicionar permissões
        $auth->add($viewOrcamentos);
        $auth->add($editOrcamentos);

        // Atribuir permissões
        $lider = $auth->getRole("lider");
        
        $auth->addChild($lider, $viewOrcamentos);
        $auth->addChild($lider, $editOrcamentos);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;
        $auth->removeAll();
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
