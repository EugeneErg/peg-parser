<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;
use EugeneErg\PegParser\Exceptions\GrammarException;

use function count;

/**
 * The expression from $min to $max times, as many as possible (greedy, without backtracking).
 *
 * A repetition that matches nothing stops the loop, so `many(optional(x))` cannot hang.
 */
final readonly class Repeat implements Expression
{
    public function __construct(
        public Expression $expression,
        public int $min = 0,
        public int|null $max = null,
    ) {
        if ($min < 0 || ($max !== null && $max < $min)) {
            throw GrammarException::invalidRepeat($min, $max);
        }
    }

    public function match(Context $context, int $offset): int
    {
        $count = count($context->output);
        $times = 0;

        while ($this->max === null || $times < $this->max) {
            $end = $this->expression->match($context, $offset);

            if ($end < 0) {
                break;
            }

            ++$times;

            if ($end === $offset) {
                // an empty match would repeat forever: it counts for every remaining time
                $times = max($times, $this->min);

                break;
            }

            $offset = $end;
        }

        if ($times < $this->min) {
            $context->rollback($count);

            return -1;
        }

        return $offset;
    }

    public function describe(): string
    {
        return $this->expression->describe();
    }
}
