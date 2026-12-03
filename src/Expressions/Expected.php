<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;

/**
 * Names the expression in errors: when it fails, "expected <description>" is reported
 * instead of the terminals inside it.
 */
final readonly class Expected implements Expression
{
    public function __construct(public string $description, public Expression $expression)
    {
    }

    public function match(Context $context, int $offset): int
    {
        ++$context->silent;

        try {
            $end = $this->expression->match($context, $offset);
        } finally {
            --$context->silent;
        }

        if ($end < 0) {
            $context->fail($offset, $this->description);
        }

        return $end;
    }

    public function describe(): string
    {
        return $this->description;
    }
}
