<?php

namespace api\modules\v1\controllers;

use Yii;
use common\models\Familia;
use common\models\Codigo;
use common\models\MembroFamilia;
use common\models\User;
use common\components\Role;
use common\components\Table;

class FamiliaController extends BaseApiController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = $this->bearerAuthBehavior();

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
     * Creating the family makes the user the owner of the family,
     * The user gets the role "owner" and gets a new record in the MembroFamilia table.
     */
    public function actionCreate()
    {
        // Ver se o user atual tem permissão para criar uma família
        $createFamilyPermission = 'create' . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $createFamilyPermission)) {
            return $this->error('O utilizador não tem permissões para criar uma família.', 403);
        }

        if (MembroFamilia::isUserMemberOfAnyActiveFamily($this->user->id)) {
            return $this->error('O utilizador já pertence a uma família ativa.', 400);
        }

        $now = time();
        $familia = new Familia();
        $familia->nome = $this->request->getBodyParam('nome');
        $familia->created_at = $now;
        $familia->updated_at = $now;

        if ($familia->save()) {
            $membroFamilia = new MembroFamilia();
            $membroFamilia->id_familia = $familia->id;
            $membroFamilia->id_user = $this->user->id;
            $membroFamilia->created_at = $now;
            $membroFamilia->updated_at = $now;

            if (!$membroFamilia->save()) {
                $familia->deleted_at = $now;
                $familia->save(false);
                return $this->error('Falha ao associar o utilizador à família.', 500, $membroFamilia->errors ?: null);
            }

            // Atribuir a role de Owner ao utilizador que criou a família
            Role::set($this->user->id, Role::Owner);

            return $this->success(
                $familia->toArray([], ['codigo']),
                'Família criada com sucesso.',
                201
            );
        }

        return $this->error('Falha ao criar a família.', 422, $familia->errors);
    }

    /**
     * Endpoint: /api/v1/familia/{id}
     *
     * Método: GET
     *
     * The user must be an active member of the family to view its details.
     */
    public function actionView($id)
    {
        $viewFamilyPermission = 'read' . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $viewFamilyPermission)) {
            return $this->error('O utilizador não tem permissões para ver a família.', 403);
        }

        if (!is_numeric($id) || (int) $id <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familia = Familia::findOne([
            'id' => (int) $id,
            'deleted_at' => null,
        ]);

        if ($familia === null) {
            return $this->error('Família não encontrada.', 404);
        }

        if (!MembroFamilia::isUserMemberOfFamily($this->user->id, $familia->id)) {
            return $this->error('Não és membro desta família.', 403);
        }

        //! A utilização do `Yii::$app` é exclusivo para esta operação (can)
        $isLeader = Yii::$app->authManager->checkAccess($this->user->id, 'update' . ucfirst(Table::Familia->value));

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
     * Returns the family of the authenticated user, if they are a member of any active family.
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

        $isLeader = Yii::$app->authManager->checkAccess($this->user->id, 'update' . ucfirst(Table::Familia->value));

        return $this->success(
            $isLeader ? $familia->toArray([], ['codigo']) : $familia,
            'Família encontrada com sucesso.',
            200
        );
    }

    /**
     * Endpoint: /api/v1/familia/join/{id}
     *
     * $id: Código de convite da família que o utilizador quer entrar
     *
     * Método: POST
     */
    public function actionJoin($id)
    {
        $joinFamilyPermission = 'create' . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $joinFamilyPermission)) {
            return $this->error('O utilizador não tem permissões para entrar numa família.', 403);
        }

        if (!is_string($id) && !is_numeric($id)) {
            return $this->error('Código de convite inválido.', 404);
        }

        $codigoTexto = trim((string) $id);
        if ($codigoTexto === '') {
            return $this->error('Código de convite inválido.', 404);
        }

        $codigo = Codigo::findOne(['codigo' => $codigoTexto, 'deleted_at' => null]);
        if ($codigo === null) {
            return $this->error('Código de convite inválido.', 404);
        }

        $familia = Familia::findOne(['id_codigo' => $codigo->id, 'deleted_at' => null]);
        if ($familia === null) {
            return $this->error('Família não encontrada.', 404);
        }

        // Verificar se o utilizador já tinha registo nesta família (ativo ou apagado)
        $existingMember = MembroFamilia::findOne([
            'id_familia' => $familia->id,
            'id_user' => $this->user->id,
        ]);

        if ($existingMember !== null && $existingMember->deleted_at === null) {
            return $this->error('O utilizador já é membro desta família.', 400);
        }

        if (MembroFamilia::isUserMemberOfAnyActiveFamily($this->user->id)) {
            return $this->error('O utilizador já pertence a outra família ativa.', 400);
        }

        $now = time();

        if ($existingMember !== null) {
            $existingMember->deleted_at = null;
            $existingMember->updated_at = $now;
            if (!$existingMember->save(false)) {
                return $this->error('Falha ao entrar na família.', 500, $existingMember->errors ?: null);
            }
        } else {
            $membroFamilia = new MembroFamilia();
            $membroFamilia->id_familia = $familia->id;
            $membroFamilia->id_user = $this->user->id;
            $membroFamilia->created_at = $now;
            $membroFamilia->updated_at = $now;

            if (!$membroFamilia->save()) {
                return $this->error('Falha ao entrar na família.', 422, $membroFamilia->errors);
            }
        }

        // Gerar e guardar novo código de convite apenas após a entrada ter sucesso
        $codeResult = $familia->newInvitationCode();
        $familia->updated_at = $now;

        if ($codeResult === null || !$familia->save(false)) {
            return $this->error('Falha ao atualizar o código de convite da família.', 500, $familia->errors ?: null);
        }

        Role::set($this->user->id, Role::Member);

        $this->publishMqttEvent(
            ["familia/{$familia->id}/geral"],
            'membro',
            'joined',
            $this->user->id,
            $familia->id
        );

        return $this->success($familia, 'Entrou na família com sucesso.', 200);
    }

    /**
     * Endpoint: /api/v1/familia/{id}/leave
     *
     * Método: DELETE
     * Remove o utilizador autenticado da família
     */
    public function actionLeave($id)
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $id;

        $model = Familia::findOne([
            'id' => $familiaId,
            'deleted_at' => null,
        ]);

        $membroFamilia = MembroFamilia::isUserMemberOfFamily($this->user->id, $familiaId);

        if ($model === null || $membroFamilia === false) {
            return $this->error('Família não encontrada.', 404);
        }

        // O owner da família não pode sair sem antes transferir a propriedade
        if (Role::get($this->user->id) === Role::Owner) {
            return $this->error('O owner da família não pode sair da família sem antes transferir a propriedade.', 403);
        }

        $now = time();
        MembroFamilia::updateAll(
            ['deleted_at' => $now, 'updated_at' => $now],
            ['id_familia' => $model->id, 'id_user' => $this->user->id, 'deleted_at' => null]
        );

        Role::set($this->user->id, Role::Pending);

        $this->publishMqttEvent(
            ["familia/{$model->id}/geral"],
            'membro',
            'left',
            $this->user->id,
            $model->id
        );

        return $this->success(null, 'Saiu da família com sucesso.', 200);
    }

    /**
     * Endpoint: /api/v1/familia/{id}
     *
     * Método: PUT
     * Atualiza os campos configuráveis da família.
     */
    public function actionUpdate($id)
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $id;

        $model = Familia::findOne([
            'id' => $familiaId,
            'deleted_at' => null,
        ]);

        if ($model === null) {
            return $this->error('Família não encontrada.', 404);
        }

        $updateFamilyPermission = 'update' . ucfirst(Table::Familia->value);
        if (
            !Yii::$app->authManager->checkAccess($this->user->id, $updateFamilyPermission)
            || !MembroFamilia::isUserMemberOfFamily($this->user->id, $model->id)
        ) {
            return $this->error('Não tens permissões para atualizar esta família.', 403);
        }

        $bodyParams = $this->request->getBodyParams();
        if (!is_array($bodyParams)) {
            $bodyParams = [];
        }

        // Permitir atualização apenas dos atributos editáveis (prevenindo mass assignment de id_codigo, deleted_at, etc.)
        if (array_key_exists('nome', $bodyParams)) {
            $model->nome = $bodyParams['nome'];
        }
        if (array_key_exists('permitir_exceder_orcamento', $bodyParams)) {
            $val = $bodyParams['permitir_exceder_orcamento'];
            $model->permitir_exceder_orcamento = is_bool($val) ? (int) $val : $val;
        }
        if (array_key_exists('permitir_exceder_bolsa', $bodyParams)) {
            $val = $bodyParams['permitir_exceder_bolsa'];
            $model->permitir_exceder_bolsa = is_bool($val) ? (int) $val : $val;
        }
        $model->updated_at = time();

        if ($model->save()) {
            $this->publishMqttEvent(
                ["familia/{$model->id}/geral"],
                'familia',
                'updated',
                $model->id,
                $model->id
            );

            return $this->success(
                $model->toArray([], ['codigo']),
                'Família atualizada com sucesso.',
                200
            );
        }

        return $this->error('Falha na atualização da família.', 422, $model->errors);
    }

    /**
     * Endpoint: /api/v1/familia/{id}
     *
     * Método: DELETE
     * Soft Delete: não apaga a linha, apenas preenche o deleted_at
     */
    public function actionDelete($id)
    {
        $deleteFamilyPermission = 'delete' . ucfirst(Table::Familia->value);
        if (!Yii::$app->authManager->checkAccess($this->user->id, $deleteFamilyPermission)) {
            return $this->error('Não tens permissões para apagar esta família.', 403);
        }

        if (!is_numeric($id) || (int) $id <= 0) {
            return $this->error('Família não encontrada.', 404);
        }

        $familiaId = (int) $id;

        $model = Familia::findOne([
            'id' => $familiaId,
            'deleted_at' => null,
        ]);

        if ($model === null) {
            return $this->error('Família não encontrada.', 404);
        }

        // Garantir que o utilizador (ex.: owner) pertence efetivamente à família que pretende apagar
        if (
            Role::get($this->user->id) !== Role::Admin
            && !MembroFamilia::isUserMemberOfFamily($this->user->id, $model->id)
        ) {
            return $this->error('Não tens permissões para apagar esta família.', 403);
        }

        // Recolher os IDs dos membros ativos antes de os marcar como deleted_at
        $memberIds = $model->getUsers()->select(['id'])->column();

        $now = time();
        $model->deleted_at = $now;
        $model->updated_at = $now;

        if (!$model->save(false)) {
            return $this->error('Falha na eliminação da família.', 500, $model->errors ?: null);
        }

        // Remover todos os membros da família e definir a role deles para "pending"
        $model->removeAllMembers();
        Role::setAll($memberIds, Role::Pending);

        $this->publishMqttEvent(
            ["familia/{$model->id}/geral"],
            'familia',
            'deleted',
            $model->id,
            $model->id
        );

        return $this->success(
            $model->toArray([], ['codigo']),
            'Família eliminada com sucesso.',
            200
        );
    }
}
