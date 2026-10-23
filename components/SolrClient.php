<?php

namespace app\components;

use Solarium\Client as SolariumClient;
use Solarium\Core\Client\Adapter\Curl;
use Symfony\Component\EventDispatcher\EventDispatcher;
use yii\base\Component;

/**
 * Yii component wrapping Solarium 6+ (Adapter + EventDispatcher constructor).
 * Drop-in replacement for sammaye\solr\Client used via Yii::$app->solr.
 */
class SolrClient extends Component {
    /** @var array Solarium endpoint options */
    public $options = [];

    /** @var SolariumClient */
    public $solr;

    public function init() {
        parent::init();
        $adapter = new Curl();
        $eventDispatcher = new EventDispatcher();
        $this->solr = new SolariumClient($adapter, $eventDispatcher, $this->options);
    }

    public function __call($name, $params) {
        if (method_exists($this->solr, $name)) {
            return call_user_func_array([$this->solr, $name], $params);
        }

        return parent::__call($name, $params);
    }
}
