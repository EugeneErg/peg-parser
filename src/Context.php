<?php

declare(strict_types=1);

namespace EugeneErg\PegParser;

use EugeneErg\PegParser\Exceptions\GrammarException;
use EugeneErg\PegParser\Nodes\Node;
use EugeneErg\PegParser\Nodes\Token;

use function array_slice;
use function count;
use function strlen;

/**
 * The state of one parse: the subject, the output being built and the furthest failure.
 *
 * @internal used by expressions, not part of the public API
 */
final class Context
{
    /**
     * @var list<Node|Token> what the expressions produced so far, in order
     */
    public array $output = [];

    /**
     * The furthest byte offset at which a terminal failed.
     */
    public int $furthest = 0;

    /**
     * @var array<string, true> descriptions of what was expected at the furthest offset
     */
    public array $expected = [];

    /**
     * Inside a predicate or an expected() label failures are not recorded.
     */
    public int $silent = 0;

    /**
     * @var array<string, true> "rule@offset" of the rules being matched, to catch left recursion
     */
    private array $active = [];

    /**
     * @var array<string, array{int, list<Node|Token>}> "rule@offset" => [end, output]
     */
    private array $memo = [];

    public readonly int $length;

    public function __construct(public readonly string $subject, private readonly Grammar $grammar)
    {
        $this->length = strlen($subject);
    }

    public function fail(int $offset, string $expected): void
    {
        if ($this->silent > 0 || $offset < $this->furthest) {
            return;
        }

        if ($offset > $this->furthest) {
            $this->furthest = $offset;
            $this->expected = [];
        }

        $this->expected[$expected] = true;
    }

    /**
     * Drops the output produced after $count items (the expression that produced it failed).
     */
    public function rollback(int $count): void
    {
        // array_pop() is O(1); array_splice() would renumber the whole list
        for ($i = count($this->output); $i > $count; --$i) {
            array_pop($this->output);
        }
    }

    /**
     * Removes and returns the output produced after $count items.
     *
     * @return list<Node|Token>
     */
    public function take(int $count): array
    {
        if (count($this->output) === $count) {
            return [];
        }

        $taken = array_slice($this->output, $count);
        $this->rollback($count);

        return $taken;
    }

    public function matchRule(string $name, int $offset): int
    {
        $key = $name . '@' . $offset;
        $memoize = $this->grammar->memoize;

        if ($memoize && isset($this->memo[$key])) {
            [$end, $output] = $this->memo[$key];

            foreach ($output as $item) {
                $this->output[] = $item;
            }

            return $end;
        }

        if (isset($this->active[$key])) {
            throw GrammarException::leftRecursion($name);
        }

        $this->active[$key] = true;
        $count = count($this->output);

        try {
            $end = $this->grammar->rule($name)->match($this, $offset);
        } finally {
            unset($this->active[$key]);
        }

        if ($memoize) {
            $this->memo[$key] = [$end, $end < 0 ? [] : array_slice($this->output, $count)];
        }

        return $end;
    }
}
