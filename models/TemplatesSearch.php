<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * TemplatesSearch represents the model behind the search form of `app\models\Templates`.
 */
class TemplatesSearch extends Templates {
    /** @var string|null Override form name when multiple search forms share one page */
    public $searchFormName;

    public function formName() {
        return $this->searchFormName ?? parent::formName();
    }

    public function rules() {
        return [
            [['id', 'profile_template_category_id', 'owner_user_id'], 'integer'],
            [['name', 'description'], 'safe'],
        ];
    }

    public function scenarios() {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied.
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params) {
        $categoryTable = ProfileTemplateCategories::tableName();
        $userTable = User::tableName();
        $query = Templates::find()->joinWith(['profileTemplateCategory', 'owner']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => [
                    'id',
                    'name',
                    'description',
                    'visible',
                    'profile_template_category_id',
                    'owner_user_id',
                    'approved_at',
                    'approval_requested_at',
                    'categoryName' => [
                        'asc' => [$categoryTable . '.name' => SORT_ASC],
                        'desc' => [$categoryTable . '.name' => SORT_DESC],
                    ],
                    'approvalStatus' => [
                        'asc' => [
                            'approved_at' => SORT_ASC,
                            'approval_requested_at' => SORT_ASC,
                        ],
                        'desc' => [
                            'approved_at' => SORT_DESC,
                            'approval_requested_at' => SORT_DESC,
                        ],
                    ],
                    'ownerUsername' => [
                        'asc' => [$userTable . '.username' => SORT_ASC],
                        'desc' => [$userTable . '.username' => SORT_DESC],
                    ],
                ],
            ],
        ]);

        $this->load($params);

        if (! $this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'profile_template_category_id' => $this->profile_template_category_id,
            'owner_user_id' => $this->owner_user_id,
        ]);

        $query->andFilterWhere(['like', 'name', $this->name])
            ->andFilterWhere(['like', 'description', $this->description]);

        return $dataProvider;
    }
}
