<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;

/**
 * A rule of the grammar, by name: makes recursion possible.
 */
final readonly class Reference implements Expression
{
    public function __construct(public string $name)
    {
    }

    public function match(Context $context, int $offset): int
    {
        return $context->matchRule($this->name, $offset);
    }

    public function describe(): string
    {
        return $this->name;
    }
}
