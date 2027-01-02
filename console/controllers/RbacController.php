<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use common\components\Role;
use common\components\Table;

class RbacController extends Controller
{
    public function actionInit() {
        $auth = Yii::$app->authManager;

        //limpar as tabelas do Rbac para evitar duplicações
        $auth->removeAll();

        // Criar as Roles
        $admin = $auth->createRole(Role::Admin);
        $owner = $auth->createRole(Role::Owner);
        $leader = $auth->createRole(Role::Leader);
        $member = $auth->createRole(Role::Member);
        $pending = $auth->createRole(Role::Pending);

        // Adicionar as Roles ao AuthManager
        $auth->add($admin);
        $auth->add($owner);
        $auth->add($leader);
        $auth->add($member);
        $auth->add($pending);

        // Criar todas as permissões de CRUD para cada entidade
        // Obter os nomes das entidades a partir do enum Table
        $entities = array_column(Table::cases(), 'value');
        
        $actions = ['create', 'read', 'update', 'delete'];

        $permissions = [];

        // Para cada entidade
        foreach ($entities as $entity) {

            // Para cada ação
            foreach ($actions as $action) {

                // Criar o nome da permissão de maneira dinâmica
                $permissionName = "{$action}" . ucfirst(rtrim($entity, 's'));

                // Criar o objeto de permissão no AuthManager
                $permission = $auth->createPermission($permissionName);

                // Configurar uma descrição para a permissão
                $permission->description = ucfirst($action) . " registo em: " . ucfirst(rtrim($entity, 's'));

                // Adicionar a permissão ao AuthManager
                $auth->add($permission);

                // Guardar a permissão criada no array de permissões
                $permissions[$entity][$action] = $permission;
            }
        }

        // Atribuir permissões às Roles conforme necessário

        // > ADMIN
        // - Backend
        $backendAccess = $auth->createPermission('backendAccess');
        $backendAccess->description = 'Acesso ao backend';
        $auth->add($backendAccess);
        $auth->addChild($admin, $backendAccess);

        // - Users
        $auth->addChild($admin, $permissions[Table::User->value]['create']);
        $auth->addChild($admin, $permissions[Table::User->value]['read']);
        $auth->addChild($admin, $permissions[Table::User->value]['update']);
        $auth->addChild($admin, $permissions[Table::User->value]['delete']);

        // - Familias
        $auth->addChild($admin, $permissions[Table::Familia->value]['create']);
        $auth->addChild($admin, $permissions[Table::Familia->value]['read']);
        $auth->addChild($admin, $permissions[Table::Familia->value]['update']);
        $auth->addChild($admin, $permissions[Table::Familia->value]['delete']);

        // > MEMBER
        // - Familias
        //! Não pode criar familia
        $auth->addChild($member, $permissions[Table::Familia->value]['read']);
        //! Não pode atualizar familia
        //! Não pode eliminar familia

        // - Orcamentos
        //! Não pode criar orcamento
        //! Não pode ver orcamento
        //! Não pode atualizar orcamento
        //! Não pode eliminar orcamento

        // - Rendimentos
        $auth->addChild($member, $permissions[Table::Rendimento->value]['create']);
        $auth->addChild($member, $permissions[Table::Rendimento->value]['read']);   //? Pode ser for dele
        $auth->addChild($member, $permissions[Table::Rendimento->value]['update']); //? Pode ser for dele
        $auth->addChild($member, $permissions[Table::Rendimento->value]['delete']); //? Pode ser for dele

        // - Bolsas
        //! Não pode criar bolsa
        $auth->addChild($member, $permissions[Table::Bolsa->value]['read']);   //? Pode ser for dele
        //! Não pode atualizar bolsa
        //! Não pode eliminar bolsa

        // - Despesas
        $auth->addChild($member, $permissions[Table::Despesa->value]['create']);
        $auth->addChild($member, $permissions[Table::Despesa->value]['read']);   //? Pode ser for dele
        $auth->addChild($member, $permissions[Table::Despesa->value]['update']); //? Pode ser for dele
        $auth->addChild($member, $permissions[Table::Despesa->value]['delete']); //? Pode ser for dele

        // > LEADER
        // - Familias
        //! Não pode criar familia
        $auth->addChild($leader, $permissions[Table::Familia->value]['read']);
        $auth->addChild($leader, $permissions[Table::Familia->value]['update']);
        //! Não pode eliminar familia

        // - Orcamentos
        $auth->addChild($leader, $permissions[Table::Orcamento->value]['create']);
        $auth->addChild($leader, $permissions[Table::Orcamento->value]['read']);
        $auth->addChild($leader, $permissions[Table::Orcamento->value]['update']);
        $auth->addChild($leader, $permissions[Table::Orcamento->value]['delete']);

        $auth->addchild($leader, $member); // Leader herda todas as permissões do Member

        // - Bolsas
        $auth->addChild($leader, $permissions[Table::Bolsa->value]['create']);
        //? Já tem permissão de leitura da bolsa (Vem do membro)
        $auth->addChild($leader, $permissions[Table::Bolsa->value]['update']);
        $auth->addChild($leader, $permissions[Table::Bolsa->value]['delete']);

        // > OWNER
        $auth->addChild($owner, $permissions[Table::Familia->value]['delete']);
        $auth->addChild($owner, $leader); // Owner herda todas as permissões do Leader

        // > PENDING
        // - Familias
        $auth->addChild($pending, $permissions[Table::Familia->value]['create']);
        //! Não pode ver familia
        //! Não pode atualizar familia
        //! Não pode eliminar familia

        // - Orcamentos
        //! Não pode criar orcamento
        //! Não pode ver orcamento
        //! Não pode atualizar orcamento
        //! Não pode eliminar orcamento

        // - Rendimentos
        //! Não pode criar rendimento
        //! Não pode ver rendimento
        //! Não pode atualizar rendimento
        //! Não pode eliminar rendimento

        // - Bolsas
        //! Não pode criar bolsa
        //! Não pode ver bolsa
        //! Não pode atualizar bolsa
        //! Não pode eliminar bolsa

        // - Despesas
        //! Não pode criar despesa
        //! Não pode ver despesa
        //! Não pode atualizar despesa
        //! Não pode eliminar despesa
    }
}