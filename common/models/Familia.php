<?php

namespace common\models;

use Yii;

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
			if (empty($this->codigo_convite)) {
                $this->codigo_convite = self::generateUniqueInvitationCode();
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
    public function extraFields()
    {
        return [
            'owner',
        ];
    }


    // CUSTOM QUERIES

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
        return $this->hasMany(Bolsa::class, ['id_familia' => 'id']);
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
     * Gets a new unique invitation code for the family.
     * 
     * @return string|null The unique invitation code, null if failed.
     */
    public function newInvitationCode(){
        // Gera um novo código de convite único pela classe codigo
        $code = Codigo::generateUniqueCode();

        if ($code === null) {
            return null; // Retorna null se não conseguiu gerar um código único
        }

        // Atualiza o id_codigo e o código da família
        $this->id_codigo = $code->id;
        $this->codigo = $code;

        // Guarda as alterações no modelo da família
        if ($this->save(false)) {
            return $code->codigo;
        }
        
        return null;
    }
}
