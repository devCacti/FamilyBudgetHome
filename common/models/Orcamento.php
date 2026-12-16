<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "orcamento".
 *
 * @property int $id
 * @property int $id_familia
 * @property int $mes
 * @property int $ano
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $deleted_at
 *
 * @property Familia $familia
 * @property Rendimento[] $rendimentos
 */
class Orcamento extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'orcamento';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['deleted_at'], 'default', 'value' => null],
            [['updated_at'], 'default', 'value' => 0],
            [['id_familia', 'mes', 'ano'], 'required'],
            [['id_familia', 'mes', 'ano', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['id_familia', 'mes', 'ano'], 'unique', 'targetAttribute' => ['id_familia', 'mes', 'ano']],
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
            'mes' => 'Mes',
            'ano' => 'Ano',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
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
     * Gets query for [[Rendimentos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRendimentos()
    {
        return $this->hasMany(Rendimento::class, ['id_orcamento' => 'id']);
    }


    /**
     * Create/Get a orcamento for each month
     * 
     * Returns a new orcamento whenever it's a new month
     * or gets the current orcamento if exists
     */
    public static function getOrCreateCurrent($familiaId): Orcamento | null {
        $mes = (int) date('n');
        $ano = (int) date("Y");

        // Verify if there is any Orcamento in the current month
        $orcamento = self::findOne([
            'id_familia' => $familiaId,
            'mes' => $mes,
            'ano' => $ano,
            'deleted_at' => null
        ]);
        
        if ($orcamento !== null) {
            return $orcamento;
        }
        
        // Get previous Orcamento
        $previous_orcamento = self::find()
            ->where(['id_familia' => $familiaId, 'deleted_at' => null])
            ->orderBy(['ano' => SORT_DESC, 'mes' => SORT_DESC])
            ->one();
        
        $orcamento = new self();
        $orcamento->id_familia = $familiaId;
        $orcamento->mes = $mes;
        $orcamento->ano = $ano;
        
        if (!$orcamento->save()) {
            return null;
        }
        
        // If previous Orcamento doesn't exist return a new Orcamento
        if ($previous_orcamento === null) {
            return $orcamento;
        }
        
        // Get Rendimentos from the previous Orcamento where mensal = 1
        $rendimentos = $previous_orcamento->getRendimentos()
            ->where(["mensal" => 1, "deleted_at" => null])
            ->all();
        
        // ICopy recurring Rendimentos from the previous month to the current month
        foreach ($rendimentos as $r) {
            $copy_rendimento = new Rendimento();
            $copy_rendimento->id_orcamento = $orcamento->id;
            $copy_rendimento->nome = $r->nome;
            $copy_rendimento->valor = $r->valor;
            $copy_rendimento->mensal = 1;
            $copy_rendimento->id_rendimento_original = $r->id_rendimento_original ?? $r->id;
            
            $copy_rendimento->save();
        }
        
        return $orcamento;
    }

    public function getTotalRendimentos(): float
    {
        return (float) $this->getRendimentos()->where(['deleted_at' => null])->sum('valor') ?? 0;
    }
}
