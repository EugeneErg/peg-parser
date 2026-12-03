<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;

/**
 * A parsing expression: matches the subject at a byte offset.
 *
 * A failed match leaves the context's output exactly as it was.
 */
interface Expression
{
    /**
     * @return int the byte offset after the match, or -1 if it does not match
     */
    public function match(Context $context, int $offset): int;

    /**
     * How the expression is shown in "expected …" of an error.
     */
    public function describe(): string;
}
