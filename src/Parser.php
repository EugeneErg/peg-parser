<?php

declare(strict_types=1);

namespace EugeneErg\PegParser;

use EugeneErg\PegParser\Exceptions\ParseException;
use EugeneErg\PegParser\Expressions\Reference;
use EugeneErg\PegParser\Nodes\Node;

/**
 * Parses a subject with a grammar into a tree of Nodes and Tokens.
 */
final readonly class Parser
{
    public function __construct(private Grammar $grammar)
    {
    }

    /**
     * @return Node named after the start rule; its children are what the grammar produced
     *
     * @throws ParseException the subject does not match the grammar, or is not valid UTF-8
     */
    public function parse(string $subject): Node
    {
        if (preg_match('{}u', $subject) !== 1) {
            throw ParseException::invalidUtf8();
        }

        $context = new Context($subject, $this->grammar);
        $end = (new Reference($this->grammar->start))->match($context, 0);

        if ($end === $context->length) {
            return new Node($this->grammar->start, $context->output, $subject, 0);
        }

        if ($end >= 0) {
            $context->fail($end, 'end of input');
        }

        throw ParseException::at($subject, $context->furthest, array_keys($context->expected));
    }

    /**
     * Whether the whole subject matches the grammar.
     */
    public function matches(string $subject): bool
    {
        if (preg_match('{}u', $subject) !== 1) {
            return false;
        }

        $context = new Context($subject, $this->grammar);

        return (new Reference($this->grammar->start))->match($context, 0) === $context->length;
    }
}
