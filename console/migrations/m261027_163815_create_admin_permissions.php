<?php

use yii\db\Migration;

class m261027_163815_create_admin_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $auth = Yii::$app->authManager;
        
        // Permissões do Admin
        $viewContasUtilizadores = $auth->createPermission('viewContasUtilizadores');
        $editEstadoContas = $auth->createPermission('editEstadoContas');
        $editLiderFamilia = $auth->createPermission('editLiderFamilia');

        // Adicionar permissões
        $auth->add($viewContasUtilizadores);
        $auth->add($editEstadoContas);
        $auth->add($editLiderFamilia);

        // Atribuir permissões
        $admin = $auth->getRole("admin");
        
        $auth->addChild($admin, $viewContasUtilizadores);
        $auth->addChild($admin, $editEstadoContas);
        $auth->addChild($admin, $editLiderFamilia);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;

        $auth->remove($auth->getPermission('viewContasUtilizadores'));
        $auth->remove($auth->getPermission('editEstadoContas'));
        $auth->remove($auth->getPermission('editLiderFamilia'));
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261027_163815_create_admin_permissions cannot be reverted.\n";

        return false;
    }
    */
}
