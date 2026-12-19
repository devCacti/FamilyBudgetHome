<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Familia;

/**
 * SearchFamilia represents the model behind the search form of `common\models\Familia`.
 */
class SearchFamilia extends Familia
{
    public $codigo_convite;

    public function rules()
    {
        return [
            [['id', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['nome', 'codigo_convite'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function beforeValidate()
    {
        // Keep this override: it stops the Familia::beforeValidate()
        // from generating a new code every time you search
        return Model::beforeValidate();
    }

    public function search($params, $formName = null)
    {
        $query = Familia::find()
            ->alias('f')
            ->joinWith('codigo c')
            ->where(['f.deleted_at' => null]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        // Allow sorting by the code column
        $dataProvider->sort->attributes['codigo_convite'] = [
            'asc' => ['c.codigo' => SORT_ASC],
            'desc' => ['c.codigo' => SORT_DESC],
        ];

        $this->load($params, $formName);

        if (!$this->validate()) {
            return $dataProvider;
        }

        // Prefix with the alias to avoid ambiguous column names after the join
        $query->andFilterWhere([
            'f.id' => $this->id,
            'f.created_at' => $this->created_at,
            'f.updated_at' => $this->updated_at,
            'f.deleted_at' => $this->deleted_at,
        ]);

        $query->andFilterWhere(['like', 'f.nome', $this->nome])
            ->andFilterWhere(['like', 'c.codigo', $this->codigo_convite]);

        return $dataProvider;
    }
}