<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "codigo".
 *
 * @property int $id
 * @property string $codigo
 * @property int $created_at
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
            [['created_at'], 'default', 'value' => time()],
            [['codigo'], 'required'],
            [['created_at'], 'integer'],
            [['codigo'], 'string', 'max' => 10],
            [['codigo'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'codigo' => 'Código',
            'created_at' => 'Created At',
        ];
    }

    /**
     * Gets query for [[Convites]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getConvites()
    {
        return $this->hasMany(Convite::class, ['id_codigo' => 'id']);
    }

    /**
     * Gets query for [[Familias]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFamilias()
    {
        return $this->hasMany(Familia::class, ['id_codigo' => 'id']);
    }

    /**
     * Generates and stores a unique code in the 'codigo' table.
     *
     * @return Codigo|null The generated unique code, null if failed.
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
        $codigoModel->created_at = time();
        
        if ($codigoModel->save()) {
            return $codigoModel;
        }

        return null; // Return null if saving the code failed
    }
}
