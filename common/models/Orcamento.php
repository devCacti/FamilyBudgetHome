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
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property Bolsa[] $bolsas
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
            [['updated_at'], 'default', 'value' => time()],
            [['deleted_at'], 'default', 'value' => null],
            [['id_familia', 'mes', 'ano', 'created_at', 'updated_at'], 'required'],
            [['id_familia', 'mes', 'ano', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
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

        public function fields()
    {
        // Verificar se o campo deleted_at é nulo antes de retornar os campos
        if ($this->deleted_at === null) {
            return [
                'id',
                'id_familia',
                'mes',
                'ano',
                'created_at',
                'updated_at'
            ];
        }

        return [
            'id',
            'id_familia',
            'mes',
            'ano',
            'created_at',
            'updated_at',
            'deleted_at'
        ];
    }

    /**
     * Gets the orcamento by its ID.
     *
     * @param int $orcamentoId
     * @return Orcamento | null
     */
    public static function getOrcamentoById(int $orcamentoId): Orcamento | null
    {
        return self::findOne([
            'id' => $orcamentoId,
            'deleted_at' => null,
        ]);
    }

    public static function getOrcamentoByIdAndFamilyId(int $orcamentoId, int $familiaId): Orcamento | null
    {
        return self::findOne([
            'id' => $orcamentoId,
            'id_familia' => $familiaId,
            'deleted_at' => null,
        ]);
    }

    /**
     * Checks if the orcamento belongs to the given family.
     *
     * @param Orcamento $orcamento
     * @param int $familiaId
     * @return bool
     */
    public static function isOrcamentoBelongsToFamily(Orcamento $orcamento, int $familiaId): bool
    {
        return $orcamento->id_familia === $familiaId;
    }

    /**
     * Checks if an orcamento exists for the given family, month, and year.
     *
     * @param int $familiaId
     * @param int $mes
     * @param int $ano
     * @return bool
     */
    public static function isThisMonthYearExists(int $familiaId, int $mes, int $ano): bool
    {
        return self::find()
            ->where(['id_familia' => $familiaId, 'mes' => $mes, 'ano' => $ano, 'deleted_at' => null])
            ->exists();
    }

    public static function createOrcamento(int $familiaId, int $mes, int $ano): Orcamento
    {
        $orcamento = new self();
        $orcamento->id_familia = $familiaId;
        $orcamento->mes = $mes;
        $orcamento->ano = $ano;
        $orcamento->created_at = time();
        $orcamento->updated_at = time();

        return $orcamento;
    }

    /**
     * Creates a new orcamento for the current month and copies recurring rendimentos
     * from the most recent previous orcamento, if one exists
     */
    public static function createCurrent(int $familiaId): ?self
    {
        $previousOrcamento = self::find()
            ->where(['id_familia' => $familiaId, 'deleted_at' => null])
            ->orderBy(['ano' => SORT_DESC, 'mes' => SORT_DESC])
            ->one();

        $orcamento = new self();
        $orcamento->id_familia = $familiaId;
        $orcamento->mes = (int) date('n');
        $orcamento->ano = (int) date('Y');

        if (!$orcamento->save()) {
            return null;
        }

        if ($previousOrcamento === null) {
            return $orcamento;
        }

        $rendimentos = $previousOrcamento->getRendimentos()
            ->where(['mensal' => 1, 'deleted_at' => null])
            ->all();

        foreach ($rendimentos as $r) {
            $copyRendimento = new Rendimento();
            $copyRendimento->id_orcamento = $orcamento->id;
            $copyRendimento->id_criador = $r->id_criador;
            $copyRendimento->nome = $r->nome;
            $copyRendimento->valor = $r->valor;
            $copyRendimento->mensal = 1;
            $copyRendimento->id_rendimento_original = $r->id_rendimento_original ?? $r->id;

            $copyRendimento->save();
        }

        return $orcamento;
    }

    /**
     * Gets the orcamento for the current month, or null if none exists yet
     */
    public static function getCurrent(int $familiaId): Orcamento | null
    {
        return self::findOne([
            'id_familia' => $familiaId,
            'mes' => (int) date('n'),
            'ano' => (int) date('Y'),
            'deleted_at' => null,
        ]);
    }

    /**
     * Gets the total value of all rendimentos for this orcamento.
     *
     * @return float
     */
    public function getTotalRendimentos(): float
    {
        return (float) $this->getRendimentos()->where(['deleted_at' => null])->sum('valor') ?? 0;
    }

    /**
     * Gets query for [[Bolsas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getBolsas()
    {
        return $this->hasMany(Bolsa::class, ['id_orcamento' => 'id'])
            ->andWhere(['deleted_at' => null]);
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
        return $this->hasMany(Rendimento::class, ['id_orcamento' => 'id'])
            ->andWhere(['deleted_at' => null]);
    }

}
