<?php

namespace app\models;

use yii\data\ActiveDataProvider;

class ConstructionSiteSearch extends ConstructionSite
{
    public $created_at_range;
    public $updated_at_range;

    public function rules(): array
    {
        return [
            [['id', 'age_id', 'x', 'y'], 'integer'],
            ['image_url', 'string'],
            [['created_at_range', 'updated_at_range'], 'match',
                'pattern' => '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2} - \d{4}-\d{2}-\d{2} \d{2}:\d{2}$/D'],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = ConstructionSite::find()->with('age');
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['age_id' => SORT_ASC, 'x' => SORT_ASC, 'y' => SORT_ASC]],
        ]);

        if ($this->load($params) && $this->validate()) {
            $query->andFilterWhere([
                'id' => $this->id,
                'age_id' => $this->age_id,
                'x' => $this->x,
                'y' => $this->y,
            ])->andFilterWhere(['like', 'image_url', $this->image_url]);

            foreach (['created_at' => $this->created_at_range, 'updated_at' => $this->updated_at_range] as $column => $range) {
                if ($range) {
                    [$start, $end] = explode(' - ', $range);
                    $query->andWhere(['between', $column, $start . ':00', $end . ':59']);
                }
            }
        }
        return $dataProvider;
    }
}
