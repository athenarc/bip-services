<?php

namespace app\models;

use yii\base\Model;
use yii\data\Pagination;

class ReadingsSearchForm extends Model {
    public $keywords;

    public $ordering;

    public function __construct($keywords = null, $ordering = null) {
        parent::__construct();

        $this->keywords = $keywords;
        $this->ordering = $ordering;
    }

    public function formName() {
        return '';
    }

    public function rules() {
        return [
            [['keywords'], 'required'],
            [['keywords'], 'string', 'min' => 3],
        ];
    }

    public function search() {
        // form keyword search query; search researcher title and description
        $query = ReadingList::find()->with('user')->andFilterWhere(['is_public' => true]);

        if (! empty($this->keywords)) {
            // split by whitespace and filter out tokens shorter than 3 characters
            $keywordsArray = preg_split('/\s+/', trim($this->keywords));
            $keywordsArray = array_values(array_filter($keywordsArray, function ($token) {
                return mb_strlen($token) >= 3;
            }));

            if (! empty($keywordsArray)) {
                // initialize the condition array
                $conditions = ['OR'];

                // loop through each token and add a LIKE condition for each column
                foreach ($keywordsArray as $keyword) {
                    $conditions[] = ['LIKE', 'title', $keyword];
                    $conditions[] = ['LIKE', 'description', $keyword];
                }

                // build the final query condition
                $query->andFilterWhere($conditions);
            }
        }

        // count all results needed for pagination
        $pagination = new Pagination([
            'totalCount' => $query->count()
        ]);

        // adjust query ordering
        if (! empty($this->ordering)) {
            $query->orderBy($this->ordering . ' ASC');
        }

        // fetch results in current page
        $rows = $query->offset($pagination->offset)
            ->limit($pagination->limit)
            ->all();

        return [
            'rows' => $rows,
            'pagination' => $pagination,
        ];
    }
}
