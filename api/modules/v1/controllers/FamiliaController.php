<?php

namespace api\modules\v1\controllers;

// Incluir os modelos necessários
use Yii;

// Modelos Common
use common\models\Familia;
use common\models\Codigo;
use common\models\MembroFamilia;
use common\models\User;
use common\components\Role;
use common\components\Table;
use api\modules\v1\components\BearerAuth;

class FamiliaController extends BaseApiController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        // Adicionar autenticação via Bearer Token
        $behaviors['authenticator'] = [
            'class' => BearerAuth::class,
            'auth' => function ($identity) {
                $this->user = $identity; // Armazenar o utilizador autenticado na propriedade $user
            },
        ];

        return $behaviors;
    }

    /**
     * Configura os verbos HTTP permitidos para os endpoints do controller.
     *
     * @return array
     */
    protected function verbs()
    {
        $verbs = parent::verbs();

        // Configurar os métodos para só aceitarem X
        $verbs['create'] = ['POST'];
        $verbs['join'] = ['POST'];
        $verbs['view'] = ['GET'];
        $verbs['my-familia'] = ['GET'];
        $verbs['update'] = ['PUT'];
        $verbs['delete'] = ['DELETE'];
        $verbs['leave'] = ['DELETE'];

        return $verbs;
    }

    /**
     * Endpoint: /api/v1/familia/create
     * 
     * Método: POST
     * 
     * Creating the family makes the user the owner and leader of the family,
     * The user gets the role "lider" and gets a new record in the MembroFamilia table with the user as a member of the family.
     */
    public function actionCreate()
    {
        // Ver se o user atual tem permissão para criar uma família
        $createFamilyPermission = "create" . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $createFamilyPermission)) {
            return $this->error('O utilizador não tem permissões para criar uma família.', 403);
        }

        $familia = new Familia();
        $familia->nome = $this->request->getBodyParam('nome'); // Obter o nome da família do corpo da requisição
        $familia->created_at = time();

        // Se foi possível guardar o registo da família, retornar uma resposta de sucesso
        if ($familia->save()) {
            // Adicionar o utilizador autenticado como membro da família
            $membroFamilia = new MembroFamilia();

            $membroFamilia->id_familia = $familia->id;
            $membroFamilia->id_user = $this->user->id;

            $membroFamilia->save();

            // Atribuir a role de Owner ao utilizador que criou a família
            Role::set($this->user->id, Role::Owner);

            return $this->success(
                $familia->toArray([], ['codigo']),
                'Família criada com sucesso.',
                201
            );
        }

        // Caso não seja possível guardar o registo, retornar uma resposta 422
        // Mudar a role do utilizador para "pendente" de novo.
        Role::set($this->user->id, Role::Pending);

        return $this->error('Falha ao criar a família.', 422, $familia->errors);
    }

    /**
     * Endpoint: /api/v1/familia/{id}
     * 
     * Método: GET
     * 
     * The user must be a member of the family to view its details,
     * Determining if the user is a member of the family can be done by checking the MembroFamilia model for a record that matches both the family ID and the user ID.
     */
    public function actionView($id)
    {
        // Ver se o utilizador autenticado tem permissão para ver a família
        $viewFamilyPermission = "read" . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $viewFamilyPermission)) {
            return $this->error('O utilizador não tem permissões para ver a família.', 403);
        }

        $familia = Familia::findOne([
            'id' => $id,
            'deleted_at' => null,
        ]);

        // Se um modelo não foi encontrado, retornar um erro
        if ($familia === null) {
            return $this->error('Família não encontrada.', 404);
        }

        // verificar que o user atual é membro da familia que quer ver
        if (!MembroFamilia::findOne(['id_familia' => $familia->id, 'id_user' => $this->user->id])) {
            return $this->error('Não és membro desta família.', 403);
        }

        // Verificar se o utilizador é lider ou membro (Membro já sabemos que é porque passou a condição anterior)
        //! A utilização do `Yii::$app` é exclusivo para esta operação (can)
        $isLeader = Yii::$app->authManager->checkAccess($this->user->id, "update" . ucfirst(Table::Familia->value));

        return $this->success(
            $isLeader ? $familia->toArray([], ['codigo']) : $familia,
            'Família encontrada com sucesso.',
            200
        );
    }

    /**
     * Endpoint: /api/v1/familia/my-familia
     *
     * Método: GET
     *
     * This endpoint returns the family of the authenticated user, if they are a member of any family.
     * If the user is not a member of any family, it returns a 404 error.
     */
    public function actionMyFamilia()
    {
        $userId = $this->user->id;
        $user = User::findOne($userId);
        $familia = $user === null ? null : $user->familia;

        if ($familia === null) {
            $membroFamilia = MembroFamilia::findOne([
                'id_user' => $userId,
                'deleted_at' => null,
            ]);

            return $this->error(
                $membroFamilia === null
                    ? 'O utilizador não é membro de nenhuma família.'
                    : 'A família do utilizador não foi encontrada.',
                404
            );
        }

        $isLeader = Yii::$app->authManager->checkAccess($this->user->id, "update" . ucfirst(Table::Familia->value));

        // Retornar a família do utilizador com sucesso
        return $this->success(
            $isLeader ? $familia->toArray([], ['codigo']) : $familia,
            'Família encontrada com sucesso.',
            200
        );
    }

    /**
     * Endpoint: /api/familia/join/{id}
     * 
     * $id: Código de convite da família que o utilizador quer entrar
     * 
     * Método: POST
     */
    public function actionJoin($id)
    {
        // Ver se o utilizador autenticado tem permissão para entrar numa família
        $joinFamilyPermission = "create" . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $joinFamilyPermission)) {
            return $this->error('O utilizador não tem permissões para entrar numa família.', 403);
        }

        $codigo = Codigo::findOne(['codigo' => $id]);

        if ($codigo === null) {
            return $this->error('Código de convite inválido.', 404);
        }

        $familia = Familia::findOne(['id_codigo' => $codigo->id, 'deleted_at' => null]);
        if ($familia === null) {
            return $this->error('Família não encontrada.', 404);
        }

        // Gerar um novo código de convite para a família
        $codeResult = $familia->newInvitationCode();

        // Verificar que o codigo convite é guardado com sucesso
        if (!$familia->save(false) || $codeResult === null) {
            return $this->error('Falha ao entrar na família.', 500, $familia->errors ?: null);
        }

        // Verificar se o utilizador já tinha registo na família (apagado ou nao)
        $existingMember = MembroFamilia::findOne([
            'id_familia' => $familia->id,
            'id_user' => $this->user->id,
        ]);

        if ($existingMember !== null) {
            if ($existingMember->deleted_at === null) {
                return $this->error('O utilizador já é membro desta família.', 400);
            }

            // Se o utilizador já tinha registo na família, apenas atualizamos o deleted_at para null
            $existingMember->deleted_at = null;
            if (!$existingMember->save(false)) {
                return $this->error('Falha ao entrar na família.', 500, $existingMember->errors ?: null);
            }

            // Atribuir a role de membro ao utilizador que entrou na família
            Role::set($this->user->id, Role::Member);

            return $this->success($familia, 'Entrou na família com sucesso.', 200);
        }

        // Adicionar o utilizador autenticado como membro da família
        $membroFamilia = new MembroFamilia();
        $membroFamilia->id_familia = $familia->id;
        $membroFamilia->id_user = $this->user->id;

        // Guardar o registo, caso dê, retornar uma resposta 200 OK com informação da família
        if ($membroFamilia->save()) {
            // Atribuir a role de membro ao utilizador que entrou na família
            Role::set($this->user->id, Role::Member);

            return $this->success($familia, 'Entrou na família com sucesso.', 200);
        }

        // Caso não seja possível guardar o registo, retornar uma resposta 422 (Por alguma razão não foi possível guardar o registo)
        return $this->error('Falha ao entrar na família.', 422, $membroFamilia->errors);
    }

    /**
     * Endpoint: /api/familia/{id}/leave
     * 
     * Método: DELETE
     * Remove o utilizador autenticado da família
     */
    public function actionLeave($id)
    {
        $model = Familia::findOne([
            'id' => $id,
            'deleted_at' => null,
        ]);

        $membroFamilia = MembroFamilia::isUserMemberOfFamily($this->user->id, $id);

        // Se um modelo não foi encontrado, retornar um erro
        if ($model === null || $membroFamilia === false) {
            return $this->error('Família não encontrada.', 404);
        }

        // Verificar se o utilizador não é o owner da família, pois o owner não pode sair da família sem antes transferir a propriedade
        if (Yii::$app->user->can(Role::Owner)) {
            return $this->error('O owner da família não pode sair da família sem antes transferir a propriedade.', 403);
        }

        // Remover o utilizador da família, meter como deleted_at, e mudar a role para "pendente"
        MembroFamilia::updateAll(
            ['deleted_at' => time()],
            ['id_familia' => $model->id, 'id_user' => $this->user->id]
        );

        // Define a role do utilizador para "pendente"
        Role::set($this->user->id, Role::Pending);

        return $this->success(null, 'Saiu da família com sucesso.', 200);
    }

    /**
     * Endpoint: /api/familia/{id}
     * 
     * Método: PUT
     * Recebe um JSON com os campos todos, e atualiza tudo (exceto as datas de criação e atualização)
     */
    public function actionUpdate($id)
    {
        $model = Familia::findOne([
            'id' => $id,
            'deleted_at' => null,
        ]);

        // Se um modelo não foi encontrado, retornar um erro
        if ($model === null) {
            return $this->error('Família não encontrada.', 404);
        }

        // verificar que o user atual é líder da família que quer atualizar
        // Tem que ter a role de "lider" para poder atualizar a família
        // Tem que ser membro da família para poder atualizar a família
        if (!Yii::$app->authManager->checkAccess($this->user->id, "edit" + Table::Familia->value)
            || !MembroFamilia::findOne(['id_familia' => $model->id, 'id_user' => $this->user->id])) {
            return $this->error('Não tens permissões para atualizar esta família.', 403);
        }

        // Atualizar os campos do modelo com os dados recebidos no corpo da requisição
        $model->load($this->request->getBodyParams(), '');

        // Guardar as alterações no modelo
        if ($model->save()) {
            $model->owner->loadRole(); // Carregar a role do owner da família
            return $this->success(
                $model->toArray([], ['owner', 'codigo']),
                'Família atualizada com sucesso.',
                200
            );
        }

        return $this->error('Falha na atualização da família.', 422, $model->errors);
    }

    /**
     * Endpoint: /api/familia/{id}
     * 
     * Método: DELETE
     * Soft Delete: nao apaga a linha, apenas preenche o deleted_at
     */
    public function actionDelete($id)
    {
        // Verificar se o user atual tem permissão para eliminar a familia
        $deleteFamilyPermission = "delete" . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $deleteFamilyPermission)) {
            return $this->error('Não tens permissões para apagar esta família.', 403);
        }

        $model = Familia::findOne([
            "id" => $id,
            "deleted_at" => null,
        ]);

        // Se um modelo não foi encontrado, retornar um erro
        if ($model === null) {
            return $this->error('Família não encontrada.', 404);
        }

        $model->deleted_at = time();

        if (!$model->save(false)) {
            return $this->error('Falha na eliminação da família.', 500, $model->errors ?: null);
        }

        $deletedModel = $model; // Guardar o modelo antes de eliminar os membros

        // Remover todos os membros da família e definir a role deles para "pendente"
        // Isto inclui o owner
        $model->removeAllMembers();

        // Eliminar verdadeiramente a família da base de dados
        $model->deleted_at = time();

        $model->save(false);

        // Update user role
        Role::set($this->user->id, Role::Pending);

        return $this->success(
            $deletedModel->toArray([], ['codigo']),
            'Família eliminada com sucesso.',
            200
        );
    }
}
