<?php

use yii\db\Migration;

class m261027_140346_create_bolsas_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $auth = Yii::$app->authManager;

        // Corrigir permissões criadas na migração anterior
        // O admin vê apenas as informações da família (nome, membros e data de criação)
        $admin = $auth->getRole('admin');
        $viewFamily = $auth->getPermission('viewFamily');

        // Permissões das bolsas
        $viewBolsas = $auth->createPermission('viewBolsas');
        $createBolsa = $auth->createPermission('createBolsa');
        $editBolsas = $auth->createPermission('editBolsas');
        $deleteBolsas = $auth->createPermission('deleteBolsas');
        $assignBolsas = $auth->createPermission('assignBolsas');

        // Adicionar permissões
        $auth->add($viewBolsas);
        $auth->add($createBolsa);
        $auth->add($editBolsas);
        $auth->add($deleteBolsas);
        $auth->add($assignBolsas);

        // Atribuir permissões
        $lider = $auth->getRole('lider');
        $member = $auth->getRole('member');

        $auth->addChild($lider, $viewBolsas);
        $auth->addChild($lider, $editBolsas);
        $auth->addChild($lider, $createBolsa);
        $auth->addChild($lider, $deleteBolsas);
        $auth->addChild($lider, $assignBolsas);

        // O membro só tem acesso às bolsas que lhe foram atribuidas
        //TODO: Criar rules 
        $auth->addChild($member, $viewBolsas);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;

        $auth->remove($auth->getPermission('viewBolsas'));
        $auth->remove($auth->getPermission('createBolsa'));
        $auth->remove($auth->getPermission('editBolsas'));
        $auth->remove($auth->getPermission('deleteBolsas'));
        $auth->remove($auth->getPermission('assignBolsas'));
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261027_140346_create_bolsas_permissions cannot be reverted.\n";

        return false;
    }
    */
}
