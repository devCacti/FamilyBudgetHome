<?php

use yii\db\Migration;

class m261023_142950_init_rbac extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $auth = Yii::$app->authManager;

        // Criar Permissões
        // CRUD para Family
        //* Permissão para criar Família
        $createFamily = $auth->createPermission('createFamily');
        $auth->add($createFamily);

        // Permissão para editar as informações da Família
        $editFamily = $auth->createPermission('editFamily');
        $auth->add($editFamily);

        // Permissão para eliminar a Família
        $eliminateFamily = $auth->createPermission('eliminateFamily');
        $auth->add($eliminateFamily);

        // Permissão para ver as informações da Família
        //? Esta permissão será depende do acesso que o utilizador tem à família, controlado por rules
        //? Dois líderes podem não ser membros da mesma família
        $viewFamily = $auth->createPermission('viewFamily');
        $auth->add($viewFamily);

        // Criar Roles e atribuir permissões
        // Role do Adminstrador de Sistema
        $admin = $auth->createRole('admin');
        $auth->add($admin);

        // Role do Líder da Família
        $lider = $auth->createRole('lider');
        $auth->add($lider);

        // Role do Membro da Família
        $member = $auth->createRole('member');
        $auth->add($member);

        // Role do Utilizador Pendente
        $pending = $auth->createRole('pending');
        $auth->add($pending);

        // Atribuir Permissões às Roles
        $auth->addChild($pending, $createFamily);
        $auth->addChild($lider, $editFamily);
        $auth->addChild($lider, $eliminateFamily);
        $auth->addChild($lider, $viewFamily);   //! Permissões precisam de regras para controlar o acesso de melhor maneira
        $auth->addChild($member, $viewFamily);  //TODO: Adicionar as regras à próxima migration
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Remover todos os roles e permissões do RBAC
        $auth = Yii::$app->authManager;
        $auth->removeAll();
        
        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261023_142950_init_rbac cannot be reverted.\n";
        
        return false;
    }
    */
}
