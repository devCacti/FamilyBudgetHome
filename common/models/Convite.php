<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "convite".
 *
 * @property int $id
 * @property int $id_familia
 * @property int $id_codigo
 * @property int|null $limite_uso
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $expires_at
 *
 * @property Codigo $codigo
 * @property Familia $familia
 * @property User[] $users
 */
class Convite extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'convite';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['limite_uso', 'expires_at'], 'default', 'value' => null],
            [['updated_at'], 'default', 'value' => 0],
            [['id_familia', 'id_codigo'], 'required'],
            [['id_familia', 'id_codigo', 'limite_uso', 'created_at', 'updated_at', 'expires_at'], 'integer'],
            [['id_familia'], 'unique'],
            [['id_codigo'], 'exist', 'skipOnError' => true, 'targetClass' => Codigo::class, 'targetAttribute' => ['id_codigo' => 'id']],
            [['id_familia'], 'exist', 'skipOnError' => true, 'targetClass' => Familia::class, 'targetAttribute' => ['id_familia' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'id_familia' => 'Id Familia',
            'id_codigo' => 'Id Codigo',
            'limite_uso' => 'Limite Uso',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'expires_at' => 'Expires At',
        ];
    }

    /**
     * Gets query for [[Codigo]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCodigo()
    {
        return $this->hasOne(Codigo::class, ['id' => 'id_codigo']);
    }

    /**
     * Gets query for [[Familia]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFamilia()
    {
        return $this->hasOne(Familia::class, ['id' => 'id_familia']);
    }    

    /**
     * Gets query for [[Users]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsers()
    {
        return $this->hasMany(User::class, ['id' => 'id_user'])->viaTable('user_convite', ['id_convite' => 'id']);
    }

    /**
     * Set new code for the invitation
     * 
     * @return string|null The new code generated for the invitation, null if failed
     */
    public function setNewCode()
    {
        // Gera um novo código de convite único pela classe codigo
        $code = Codigo::generateUniqueCode();

        // Update the convite with the new code
        $this->id_codigo = $code->id;
        $this->codigo = $code;

        // Save the changes to the database
        if ($this->save()) {
            return $code->codigo;
        }
        return null;
    }

    /**
     * Check if the invitation has expired
     * 
     * @return bool True if the invitation has expired, false otherwise
     */
    public function isExpired() {
        if ($this->expires_at === null) {
            return false; // No expiration set
        }
        return time() > $this->expires_at;
    }

    /**
     * Check if the invitation has reached its usage limit
     * 
     * @return bool True if the invitation has reached its usage limit, false otherwise
     */
    public function hasReachedUsageLimit() {
        if ($this->limite_uso === null) {
            return false; // No usage limit set
        }

        // The limite_uso is decremented each time the invitation is used
        return $this->limite_uso <= 0;
    }
}
