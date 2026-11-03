<?php

namespace app\components\SearchStrategy\Nodes;

class OrNode
{
    /** @var string */
    public $type = 'Or';

    /** @var array */
    public $children;

    public function __construct(array $children)
    {
        $this->children = $children;
    }
}
