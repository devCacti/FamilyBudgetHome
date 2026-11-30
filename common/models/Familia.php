<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "familia".
 *
 * @property int $id
 * @property string $nome
 * @property string $codigo_convite
 * @property int|null $owner_id
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $deleted_at
 *
 * @property Bolsa[] $bolsas
 * @property Orcamento[] $orcamentos
 * @property User $owner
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
            [['updated_at'], 'default', 'value' => time()],
            [['created_at'], 'default', 'value' => time()],
            [['nome', 'codigo_convite', 'owner_id'], 'required'],
            [['owner_id', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['nome'], 'string', 'max' => 255],
            [['codigo_convite'], 'string', 'max' => 10],
            [['codigo_convite'], 'unique'],
            // Adiciona a validação para garantir que o owner_id existe na tabela User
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
            'nome' => 'Nome',
            'codigo_convite' => 'Codigo Convite',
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
     * Generates a unique invitation code
     */
    public static function generateUniqueInvitationCode()
    {
        // 
        do {
            $code = strtoupper(bin2hex(random_bytes(4))); // Generates an 8-character code
        } while (self::find()->where(['codigo_convite' => $code])->exists());

        return $code;
    }
}
