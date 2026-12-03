<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;

use function count;

/**
 * Every expression, one after another.
 */
final readonly class Sequence implements Expression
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
        $count = count($context->output);

        foreach ($this->expressions as $expression) {
            $offset = $expression->match($context, $offset);

            if ($offset < 0) {
                $context->rollback($count);

                return -1;
            }
        }

        return $offset;
    }

    public function describe(): string
    {
        return $this->expressions === [] ? '""' : $this->expressions[0]->describe();
    }
}
