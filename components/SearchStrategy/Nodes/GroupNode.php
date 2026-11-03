<?php

namespace app\components\SearchStrategy\Nodes;

class GroupNode
{
    /** @var string */
    public $type = 'Group';

    /** @var mixed */
    public $child;

    public function __construct($child)
    {
        $this->child = $child;
    }
}
