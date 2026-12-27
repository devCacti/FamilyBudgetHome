<?php

namespace common\models;

use Yii;
use common\components\FamiliaRole;

/**
 * This is the model class for table "familia".
 *
 * @property int $id
 * @property int|null $id_codigo
 * @property string $nome
 * @property int $owner_id
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $deleted_at
 *
 * @property Bolsa[] $bolsas
 * @property Codigo $codigo
 * @property Convite $convite
 * @property Orcamento[] $orcamentos
 * @property User $owner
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
    public function rules()
    {
        return [
            [['id_codigo', 'deleted_at'], 'default', 'value' => null],
            [['updated_at'], 'default', 'value' => time()],
            [['id_codigo', 'owner_id', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['nome', 'owner_id'], 'required'],
            [['nome'], 'string', 'max' => 255],
            [['id_codigo'], 'exist', 'skipOnError' => true, 'targetClass' => Codigo::class, 'targetAttribute' => ['id_codigo' => 'id']],
            [['owner_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['owner_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'id_codigo' => 'Id Codigo',
            'nome' => 'Nome',
            'owner_id' => 'Owner ID',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function fields()
    {
        // Verificar se o campo deleted_at é nulo antes de retornar os campos
        if ($this->deleted_at === null) {
            return [
                'id',
                'nome',
                'created_at',
                'updated_at'
            ];
        }
        return [
            'id',
            'nome',
            'created_at',
            'updated_at',
            'deleted_at'
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function extraFields()
    {
        return [
            'owner',
            'codigo'
        ];
    }


    // CUSTOM QUERIES

    /**
     * Retorna a família com o ID fornecido, apenas se não estiver marcada como eliminada.
     * @param mixed $id
     * @return Familia|null
     */
    public static function getFamilyById($id)
    {
        return static::find()
            ->where(['id' => $id, 'deleted_at' => null])
            ->one();
    }

    /**
     * Gets query for [[Owner]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOwner()
    {
        return $this->hasOne(User::class, ['id' => 'owner_id']);
    }

    /**
     * Gets query for [[Bolsas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getBolsas()
    {
        return $this->hasMany(Bolsa::class, ['id_familia' => 'id'])
            ->andWhere(['deleted_at' => null]);
    }

    /**
     * Gets query for [[Orcamentos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrcamentos()
    {
        return $this->hasMany(Orcamento::class, ['id_familia' => 'id'])
            ->andWhere(['deleted_at' => null]);
    }

    public function getCodigo()
    {
        return $this->hasOne(Codigo::class, ['id' => 'id_codigo']);
    }

    /**
     * Gets a new unique invitation code for the family.
     * 
     * @return string|null The unique invitation code, null if failed.
     */
    public function newInvitationCode()
    {
        // Gera um novo código de convite único pela classe Codigo
        $code = Codigo::generateUniqueCode();

        if ($code === null) {
            return null; // não conseguiu gerar um código único
        }

        // Só associa o código; quem grava a família é o save() de quem chamou
        $this->id_codigo = $code->id;

        return $code->codigo;
    }

    /**
     * Gets all users associated with this family
     * 
     * @return Yii\db\ActiveQuery<User>
     */
    public function getUsers()
    {
        return $this->hasMany(User::class, ['id' => 'id_user'])
            ->viaTable('membro_familia', ['id_familia' => 'id']);
    }

    /**
     * Removes user with {@abstract id}
     */
    public function removeUser($userId)
    {
        // Remover o utilizador da família, meter como deleted_at, e mudar a role para "pendente"
        MembroFamilia::updateAll(
            ['deleted_at' => time()],
            ['id_familia' => $this->id, 'id_user' => $userId]
        );

        // Define a role do utilizador para "pendente"
        FamiliaRole::set($userId, FamiliaRole::PENDING);
    }


    /**
     * Removes all users from the family and sets their roles to "pending".
     * 
     * @return void
     */
    public function removeAllMembers()
    {
        $users = $this->users;

        foreach ($users as $user) {
            // Remover o utilizador da família
            MembroFamilia::deleteAll(['id_familia' => $this->id, 'id_user' => $user->id]);

            // Define a role do utilizador para "pendente"
            FamiliaRole::set($user->id, FamiliaRole::PENDING);
        }
    }
    
    public function afterSave($insert, $changedAttributes) {
        parent::afterSave($insert, $changedAttributes);
        
        if ($insert) {
            // Criar um novo orçamento depois da criação da familia
            $orcamento = new Orcamento(); 
            $orcamento->id_familia = $this->id;
            $orcamento->mes = (int) date('n');
            $orcamento->mes = (int) date('Y');
            $orcamento->save();
        }
    }
}
