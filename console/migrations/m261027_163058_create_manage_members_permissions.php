<?php

use yii\db\Migration;

class m261027_163058_create_manage_members_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $auth = Yii::$app->authManager;
        
        // Permissões que o Lider pode fazer nos membros da familia 
        $removeMembros = $auth->createPermission('removeMembros');
        $editRolesMembros = $auth->createPermission('editRolesMembros');

        // Adicionar permissões
        $auth->add($removeMembros);
        $auth->add($editRolesMembros);

        // Atribuir permissões
        $lider = $auth->getRole("lider");
        
        $auth->addChild($lider, $removeMembros);
        $auth->addChild($lider, $editRolesMembros);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;

        $auth->remove($auth->getPermission('removeMembros'));
        $auth->remove($auth->getPermission('editRolesMembros'));
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261027_163058_create_manage_members_permissions cannot be reverted.\n";

        return false;
    }
    */
}
