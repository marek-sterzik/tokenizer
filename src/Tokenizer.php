<?php

namespace Sterzik\Tokenizer;

use Generator;
use Exception;

class Tokenizer
{
    private array $descriptors = [];
    private string $mode = "default";

    public function define(TokenDescriptor $descriptor): self
    {
        $descriptor = clone $descriptor;
        $prefix = $descriptor->getPrefix() . ":";
        $firstOnly = $descriptor->storeFirstOnly();
        foreach ($descriptor->getModes() as $mode) {
            $fullMode = $prefix . $mode;
            if (!isset($this->descriptors[$fullMode])) {
                $this->descriptors[$fullMode] = [$descriptor];
            } elseif (!$firstOnly) {
                $this->descriptors[$fullMode][] = $descriptor;
            }
        }
        return $this;
    }

    public function setMode(string $mode): self
    {
        $this->mode = $mode;
        return $this;
    }

    private function getMode(string $prefix): string
    {
        return sprintf("%s:%s", $prefix, $this->mode);
    }

    public function tokenizeString(string $string): Generator
    {
        $position = new Position();
        while ($string !== '') {
            $token = null;
            foreach (["norm", "err"] as $prefix) {
                $descriptors = $this->descriptors[$this->getMode($prefix)] ?? [];
                foreach ($descriptors as $descriptor) {
                    $token = $descriptor->createToken($string, $position);
                    if ($token !== null) {
                        break 2;
                    }
                }
            }
            if ($token !== null) {
                if (!$descriptor->isIgnored()) {
                    yield $token;
                }
            } else {
                throw new Exception("Invalid character");
            }
        }
        $eofDescriptor = $this->descriptors[$this->getMode('eof')][0] ?? null;
        if ($eofDescriptor !== null) {
            $token = $eofDescriptor->createToken($string, $position);
            if (!$eofDescriptor->isIgnored()) {
                yield $token;
            }
        }
    }

    public function tokenizeFile(string $fileName): Generator
    {
        $content = @file_get_contents($fileName);
        if (!is_string($content)) {
            throw new Exception(sprintf("Cannot read file: %s", $fileName));
        }
        return $this->tokenizeString($content);
    }
}
