<?php

use yii\db\Migration;

class m261027_153951_create_rendimentos_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $auth = Yii::$app->authManager;
        
        // Permissões dos Rendimentos 
        $viewRendimentos = $auth->createPermission('viewRendimentos');
        $createRendimentos = $auth->createPermission('createRendimentos');
        $editRendimentos = $auth->createPermission('editRendimentos');
        $deleteRendimentos = $auth->createPermission('deleteRendimentos');

        // Adicionar permissões
        $auth->add($viewRendimentos);
        $auth->add($createRendimentos);
        $auth->add($editRendimentos);
        $auth->add($deleteRendimentos);

        // Atribuir permissões
        $lider = $auth->getRole("lider");
        $member = $auth->getRole('member');
        
        $auth->addChild($lider, $viewRendimentos);
        $auth->addChild($lider, $createRendimentos);
        $auth->addChild($lider, $editRendimentos);
        $auth->addChild($lider, $deleteRendimentos);
        

        // O membro só vê, edita e elimina os rendimentos que criou
        $auth->addChild($member, $createRendimentos);
        $auth->addChild($member, $viewRendimentos);
        $auth->addChild($member, $editRendimentos);
        $auth->addChild($member, $deleteRendimentos);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;

        $auth->remove($auth->getPermission('viewRendimentos'));
        $auth->remove($auth->getPermission('createRendimentos'));
        $auth->remove($auth->getPermission('editRendimentos'));
        $auth->remove($auth->getPermission('deleteRendimentos'));
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261027_153951_create_rendimentos_permissions cannot be reverted.\n";

        return false;
    }
    */
}
