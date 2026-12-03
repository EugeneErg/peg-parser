<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;
use EugeneErg\PegParser\Nodes\Node;

use function count;

/**
 * Wraps what the expression produced into a named Node.
 */
final readonly class NodeExpression implements Expression
{
    public function __construct(public string $name, public Expression $expression)
    {
    }

    public function match(Context $context, int $offset): int
    {
        $count = count($context->output);
        $end = $this->expression->match($context, $offset);

        if ($end >= 0) {
            $children = $context->take($count);
            $context->output[] = new Node(
                $this->name,
                $children,
                substr($context->subject, $offset, $end - $offset),
                $offset,
            );
        }

        return $end;
    }

    public function describe(): string
    {
        return $this->expression->describe();
    }
}
