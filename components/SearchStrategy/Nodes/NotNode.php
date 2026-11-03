<?php

namespace app\components\SearchStrategy\Nodes;

class NotNode
{
    /** @var string */
    public $type = 'Not';

    /** @var mixed */
    public $operand;

    public function __construct($operand)
    {
        $this->operand = $operand;
    }
}
