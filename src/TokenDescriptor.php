<?php

namespace Sterzik\Tokenizer;

use Exception;

class TokenDescriptor
{
    const PATTERN_EOF = null;
    const PATTERN_ERR = '';
    public static function PATTERN_EOF(): null
    {
        return self::PATTERN_EOF;
    }

    public static function PATTERN_ERR(): string
    {
        return self::PATTERN_ERR;
    }
    public static function PATTERN_STR(string $string): string
    {
        return '/' . preg_quote($string, '/') . '/';
    }

    private ?string $regexp;
    private string $label;
    private array $modes = ["default"];
    private bool $ignored = false;
    private array $transformers = [];


    public static function get(?string $regexp, string $label)
    {
        return new self($regexp, $label);
    }

    public function __construct(?string $regexp, string $label)
    {
        $this->regexp = $this->adjustRegexp($regexp);
        $this->label = $label;
    }

    private function adjustRegexp(?string $regexp): ?string
    {
        if ($regexp === null || $regexp === '') {
            return $regexp;
        }
        if (preg_match('/^(.)\^?(.*)\1$/', $regexp, $matches)) {
            return $matches[1] . '^' . $matches[2] . $matches[1];
        }
        throw new Exception(sprintf("Invalid regexp: %s", $regexp));
    }

    public function inModes(array $modes): self
    {
        $this->modes = $modes;
        return $this;
    }

    public function ignored(bool $ignored = true): self
    {
        $this->ignored = true;
        return $this;
    }

    public function isIgnored(): bool
    {
        return $this->ignored;
    }

    public function getModes(): array
    {
        return $this->modes;
    }

    public function getPrefix(): string
    {
        if ($this->regexp === self::PATTERN_EOF) {
            return 'eof';
        } elseif ($this->regexp === self::PATTERN_ERR) {
            return 'err';
        }
        return 'norm';
    }

    public function transform(callable $transformer): self
    {
        $this->transformers[] = $transformer;
        return $this;
    }

    public function storeFirstOnly(): bool
    {
        return $this->getPrefix() !== 'norm';
    }

    public function createToken(string &$string, Position $position): ?Token
    {
        $tokenData = $this->matchString($string);
        if ($tokenData === null) {
            return null;
        }
        $tokenPosition = clone $position;
        if ($tokenData !== "") {
            $position->addString($tokenData);
        }
        $token = new Token($this->label, $tokenData, $tokenPosition);
        foreach ($this->transformers as $transformer) {
            $ret = $transformer($token);
            if ($ret instanceof Token) {
                $token = $ret;
            }
        }
        return $token;
    }

    private function matchString(string &$string): ?string
    {
        if ($this->regexp === self::PATTERN_EOF) {
            return '';
        }
        if ($this->regexp === self::PATTERN_ERR) {
            $data = substr($string, 0, 1);
            $string = substr($string, 1);
            return $data;
        }
        if (preg_match($this->regexp, $string, $matches)) {
            if ($matches[0] === '') {
                return null;
            }

            $string = substr($string, strlen($matches[0]));
            return $matches[0];
        }
        return null;
    }
}
