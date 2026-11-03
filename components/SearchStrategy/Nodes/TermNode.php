<?php

namespace app\components\SearchStrategy\Nodes;

class TermNode
{
    /** @var string */
    public $type = 'Term';

    /** @var string */
    public $value;

    /** @var string|null */
    public $field;

    public function __construct(string $value, ?string $field = null)
    {
        $this->value = $value;
        $this->field = $field;
    }
}
