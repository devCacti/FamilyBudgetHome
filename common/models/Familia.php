<?php

namespace common\models;

use Yii;
use common\components\Role;

/**
 * This is the model class for table "familia".
 *
 * @property int $id
 * @property string $nome
 * @property int|null $id_codigo
 * @property int|null $permitir_exceder_orcamento
 * @property int|null $permitir_exceder_bolsa
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property Codigo $codigo
 * @property Convite[] $convites
 * @property MembroFamilia[] $membroFamilias
 * @property Orcamento[] $orcamentos
 * @property User[] $users
 */
class Familia extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'familia';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['updated_at'], 'default', 'value' => time()],
            [['created_at'], 'default', 'value' => time()],
            [['id_codigo', 'deleted_at'], 'default', 'value' => null],
            [['permitir_exceder_bolsa'], 'default', 'value' => 0],
            [['permitir_exceder_orcamento'], 'default', 'value' => 0],
            [['nome', 'created_at', 'updated_at'], 'required'],
            [['id_codigo', 'permitir_exceder_orcamento', 'permitir_exceder_bolsa', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['nome'], 'string', 'max' => 255],
            [['id_codigo'], 'exist', 'skipOnError' => true, 'targetClass' => Codigo::class, 'targetAttribute' => ['id_codigo' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nome' => 'Nome',
            'id_codigo' => 'Id Codigo',
            'permitir_exceder_orcamento' => 'Permitir Exceder Orcamento',
            'permitir_exceder_bolsa' => 'Permitir Exceder Bolsa',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Gera automaticamente um código único antes de validar.
     */
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
			// Apenas gera um codigo na criação de uma familia
			if (empty($this->id_codigo)) {
                $this->newInvitationCode();
            }
            return true;
        }
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function fields()
    {
        $fields = [
            'id',
            'nome',
            'permitir_exceder_orcamento',
            'permitir_exceder_bolsa',
            'membros',
            'created_at',
            'updated_at'
        ];

        if ($this->deleted_at !== null) {
            $fields[] = 'deleted_at';
        }

        $fields['membros'] = function () {
            return $this->getMembrosComRole(); // Retorna os membros com suas roles
        };

        return $fields;
    }

    /**
     * {@inheritdoc}
     */
    public function extraFields(){
        return [
            'codigo' => function () {
                return $this->getCodigo()->select(['id', 'codigo', 'descricao'])->one();
            },
            'convites',
            'orcamentos'
        ];
    }


    // As nossas funções personalizadas
    /**
     * Gets a new unique invitation code for the family.
     * 
     * @return string|null The unique invitation code, null if failed.
     */
    public function newInvitationCode()
    {
        // Gera um novo código de convite único pela classe Codigo
        $code = Codigo::generateUniqueCode();

        // Só associa o código; quem grava a família é o save() de quem chamou
        $this->id_codigo = $code->id;

        return $code->codigo;
    }

    /**
     * Gets the invitation code for the family.
     * 
     * @return string|null The invitation code, null if not set.
     */
    public function getInvitationCode()
    {
        if ($this->codigo) {
            return $this->codigo->codigo;
        }
        return null;
    }

    /**
     * Gets query for [[MembroFamilias]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMembrosFamilia()
    {
        return $this->hasMany(MembroFamilia::class, ['id_familia' => 'id'])
            ->andWhere(['deleted_at' => null]);
    }

    public function getMembrosComRole()
    {
        $auth = Yii::$app->authManager;
        $users = $this->getUsers()->select(['id', 'username'])->asArray()->all();

        foreach ($users as &$user) {
            $roles = $auth->getRolesByUser($user['id']);
            $user['role'] = array_key_first($roles); // null se não tiver role
        }

        return $users;
    }

    /**
     * Removes user with {@abstract id}
     */
    public function removeMember($userId)
    {
        // Remover o utilizador da família, meter como deleted_at, e mudar a role para "pendente"
        MembroFamilia::updateAll(
            ['deleted_at' => time()],
            ['id_familia' => $this->id, 'id_user' => $userId]
        );

        // Define a role do utilizador para "pendente"
        Role::set($userId, Role::Pending);
    }

    /**
     * Removes all members from the family and sets their role to "pending".
     */
    public function removeAllMembers()
    {
        // Remover todos os membros da família, meter como deleted_at, e mudar a role para "pendente"
        MembroFamilia::updateAll(
            ['deleted_at' => time()],
            ['id_familia' => $this->id]
        );

        // Define a role de todos os membros para "pendente"
        Role::setAll($this->getUsers()->select(['id'])->column(), Role::Pending);
    }


    // Queries Geradas Automaticamente pelo Gii

    /**
     * Gets query for [[Codigo]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCodigo()
    {
        return $this->hasOne(Codigo::class, ['id' => 'id_codigo'])
            ->andWhere(['deleted_at' => null]);
    }

    /**
     * Gets query for [[Convites]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getConvites()
    {
        return $this->hasMany(Convite::class, ['id_familia' => 'id']);
    }

    /**
     * Gets query for [[Orcamentos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrcamentos()
    {
        return $this->hasMany(Orcamento::class, ['id_familia' => 'id']);
    }

    /**
     * Gets query for [[Users]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsers()
    {
        return $this->hasMany(User::class, ['id' => 'id_user'])->viaTable('membro_familia', ['id_familia' => 'id'], function ($query) {
            $query->andWhere(['deleted_at' => null]);
        });
    }

}
