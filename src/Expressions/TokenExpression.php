<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;
use EugeneErg\PegParser\Nodes\Token;

use function count;

/**
 * Turns the text matched by the expression into a named Token.
 * Whatever the expression itself produced is dropped.
 */
final readonly class TokenExpression implements Expression
{
    /**
     * @param string|null $value the token's value instead of the matched text
     */
    public function __construct(
        public string $name,
        public Expression $expression,
        public string|null $value = null,
    ) {
    }

    public function match(Context $context, int $offset): int
    {
        $groups = [];

        if ($this->expression instanceof Pattern) {
            $end = $this->expression->matchGroups($context, $offset, $groups);
        } else {
            $count = count($context->output);
            $end = $this->expression->match($context, $offset);
            $context->rollback($count);
        }

        if ($end >= 0) {
            $text = substr($context->subject, $offset, $end - $offset);
            $context->output[] = new Token($this->name, $this->value ?? $text, $text, $offset, $groups);
        }

        return $end;
    }

    public function describe(): string
    {
        return $this->expression->describe();
    }
}
