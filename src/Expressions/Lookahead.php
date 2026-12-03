<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;

use function count;

/**
 * Checks what follows without consuming it: &e (must match) or !e (must not match).
 * Produces nothing.
 */
final readonly class Lookahead implements Expression
{
    public function __construct(public Expression $expression, public bool $negative = false)
    {
    }

    public function match(Context $context, int $offset): int
    {
        $count = count($context->output);
        ++$context->silent;

        try {
            $matched = $this->expression->match($context, $offset) >= 0;
        } finally {
            --$context->silent;
            $context->rollback($count);
        }

        if ($matched !== $this->negative) {
            return $offset;
        }

        $context->fail($offset, $this->describe());

        return -1;
    }

    public function describe(): string
    {
        return ($this->negative ? 'not ' : '') . $this->expression->describe();
    }
}
