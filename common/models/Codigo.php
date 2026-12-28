<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "codigo".
 *
 * @property int $id
 * @property string $codigo
 * @property string $descricao
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property Convite[] $convites
 * @property Familia[] $familias
 */
class Codigo extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'codigo';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['deleted_at'], 'default', 'value' => null],
            [['codigo', 'descricao', 'created_at', 'updated_at'], 'required'],
            [['created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['codigo', 'descricao'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'codigo' => 'Codigo',
            'descricao' => 'Descricao',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Generates and stores a unique code in the 'codigo' table.
     *
     * @return Codigo The generated unique code, null if failed.
     */
    public static function generateUniqueCode()
    {
        do {
            // Generate a random 6-character alphanumeric code
            $code = substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);
        } while (self::find()->where(['codigo' => $code])->exists()); // Check if the code already exists

        // Create a new Codigo model and save the generated code
        $codigoModel = new self();
        $codigoModel->codigo = $code;
        $codigoModel->descricao = 'Código gerado automaticamente';
        $codigoModel->created_at = time();
        $codigoModel->updated_at = time();
        $codigoModel->deleted_at = null;
        
        if ($codigoModel->save()) {
            return $codigoModel;
        }
        
        throw new \Exception('Failed to save the generated code.');
    }

    /**
     * Gets query for [[Convites]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getConvites()
    {
        return $this->hasMany(Convite::class, ['id_codigo' => 'id'])
            ->andWhere(['deleted_at' => null]); // Only include active convites
    }

    /**
     * Gets query for [[Familias]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFamilias()
    {
        return $this->hasMany(Familia::class, ['id_codigo' => 'id'])
            ->andWhere(['deleted_at' => null]); // Only include active familias
    }

}
