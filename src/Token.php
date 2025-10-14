<?php

namespace Sterzik\Tokenizer;


class Token
{
    public function __construct(private string $label, private mixed $data, private Position $position)
    {
    }

    public function setLabel(string $label): self
    {
        $this->label = $label;
        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setData(mixed $data): self
    {
        $this->data = $data;
        return $this;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    public function getPosition(): Position
    {
        return $this->position;
    }
}
