<?php

use yii\db\Migration;

class m261027_151026_create_despesas_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $auth = Yii::$app->authManager;
        
        // Permissões das despesas
        $viewDespesas = $auth->createPermission('viewDespesas');
        $createDespesas = $auth->createPermission('createDespesas');
        $editDespesas = $auth->createPermission('editDespesas');
        $deleteDespesas = $auth->createPermission('deleteDespesas');

        // Adicionar permissões
        $auth->add($viewDespesas);
        $auth->add($createDespesas);
        $auth->add($editDespesas);
        $auth->add($deleteDespesas);

        // Atribuir permissões
        $lider = $auth->getRole("lider");
        $member = $auth->getRole('member');
        
        $auth->addChild($lider, $viewDespesas);
        $auth->addChild($lider, $createDespesas);
        $auth->addChild($lider, $editDespesas);
        $auth->addChild($lider, $deleteDespesas);
        
        $auth->addChild($member, $createDespesas);

        // O membro só vê, edita e elimina as despesas que criou
        $auth->addChild($member, $viewDespesas);
        $auth->addChild($member, $editDespesas);
        $auth->addChild($member, $deleteDespesas);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;

        $auth->remove($auth->getPermission('viewDespesas'));
        $auth->remove($auth->getPermission('createDespesas'));
        $auth->remove($auth->getPermission('editDespesas'));
        $auth->remove($auth->getPermission('deleteDespesas'));
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261027_151026_create_despesas_permissions cannot be reverted.\n";

        return false;
    }
    */
}
