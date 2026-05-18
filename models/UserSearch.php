<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * UserSearch for the admin users list.
 */
class UserSearch extends User {
    public function rules() {
        return [
            [['id'], 'integer'],
            [['username', 'email', 'role', 'auth_provider'], 'safe'],
        ];
    }

    public function scenarios() {
        return Model::scenarios();
    }

    public function search(array $params): ActiveDataProvider {
        $query = User::find()->orderBy(['registered_at' => SORT_DESC, 'id' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
            'sort' => [
                'defaultOrder' => ['registered_at' => SORT_DESC],
                'attributes' => [
                    'id',
                    'username',
                    'email',
                    'role',
                    'registered_at',
                    'last_login',
                    'last_visited',
                ],
            ],
        ]);

        $this->load($params);

        if (! $this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'role' => $this->role,
            'auth_provider' => $this->auth_provider,
        ]);

        $query->andFilterWhere(['like', 'username', $this->username])
            ->andFilterWhere(['like', 'email', $this->email]);

        return $dataProvider;
    }
}
