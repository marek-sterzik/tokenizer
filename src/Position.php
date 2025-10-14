<?php

namespace Sterzik\Tokenizer;

class Position
{
    public function __construct()
    {
    }

    public function addString(string $string): self
    {
        return $this;
    }
}
