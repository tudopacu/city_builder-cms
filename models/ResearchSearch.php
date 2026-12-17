<?php

namespace app\models;

use yii\data\ActiveDataProvider;

class ResearchSearch extends Research
{
    public function rules()
    {
        return [
            ['name', 'trim'],
            ['name', 'string'],
            [['age_id', 'cost_quantity', 'duration_seconds'], 'integer'],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = Research::find()->joinWith('age')->with(['parent', 'costItem', 'additionalCosts.item']);
        $totalCost = 'researches.cost_quantity + COALESCE((SELECT SUM(c.quantity) FROM research_additional_costs c WHERE c.research_id = researches.id), 0)';
        $sort = [];
        foreach ([
            'age_id' => ['ages.sort_order', 'ages.id'],
            'name' => ['researches.name'],
            'cost_quantity' => [$totalCost],
            'duration_seconds' => ['researches.duration_seconds'],
        ] as $attribute => $columns) {
            $sort[$attribute] = [
                'asc' => array_fill_keys($columns, SORT_ASC) + ['researches.id' => SORT_ASC],
                'desc' => array_fill_keys($columns, SORT_DESC) + ['researches.id' => SORT_ASC],
            ];
        }
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['attributes' => $sort, 'defaultOrder' => ['age_id' => SORT_ASC]],
        ]);

        if ($this->load($params) && $this->validate()) {
            $query->andFilterWhere([
                'researches.age_id' => $this->age_id,
                'researches.duration_seconds' => $this->duration_seconds,
            ])->andFilterWhere(['=', new \yii\db\Expression($totalCost), $this->cost_quantity])
                ->andFilterWhere(['like', 'researches.name', $this->name]);
        }
        return $provider;
    }
}
