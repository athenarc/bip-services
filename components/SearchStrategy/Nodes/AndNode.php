<?php

namespace app\components\SearchStrategy\Nodes;

class AndNode
{
    /** @var string */
    public $type = 'And';

    /** @var array */
    public $children;

    /** @var bool */
    public $isImplicit;

    public function __construct(array $children, bool $isImplicit = false)
    {
        $this->children = $children;
        $this->isImplicit = $isImplicit;
    }
}
