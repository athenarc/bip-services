<?php

namespace app\components\SearchStrategy\Nodes;

class PhraseNode
{
    /** @var string */
    public $type = 'Phrase';

    /** @var string */
    public $value;

    /** @var int|null */
    public $slop;

    /** @var string|null */
    public $field;

    public function __construct(string $value, ?int $slop = null, ?string $field = null)
    {
        $this->value = $value;
        $this->slop = $slop;
        $this->field = $field;
    }
}
