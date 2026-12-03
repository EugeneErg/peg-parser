<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;

/**
 * The first expression that matches, tried in order (ordered choice).
 */
final readonly class Choice implements Expression
{
    /**
     * @var list<Expression>
     */
    public array $expressions;

    public function __construct(Expression ...$expressions)
    {
        $this->expressions = array_values($expressions);
    }

    public function match(Context $context, int $offset): int
    {
        foreach ($this->expressions as $expression) {
            $end = $expression->match($context, $offset);

            if ($end >= 0) {
                return $end;
            }
        }

        return -1;
    }

    public function describe(): string
    {
        return implode(' or ', array_map(static fn (Expression $e): string => $e->describe(), $this->expressions));
    }
}
