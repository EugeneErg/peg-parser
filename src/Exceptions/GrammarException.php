<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Exceptions;

use LogicException;

/**
 * The grammar itself is wrong: a mistake of the code that builds it, not of the subject.
 */
final class GrammarException extends LogicException
{
    public static function invalidPattern(string $pattern, string $reason): self
    {
        return new self('Invalid pattern /' . $pattern . '/: ' . $reason . '.');
    }

    public static function matchFailed(string $pattern, int $offset, string $reason): self
    {
        return new self('Pattern /' . $pattern . '/ could not be matched at byte ' . $offset . ': ' . $reason
            . '. Rewrite it with possessive quantifiers or split it into several expressions.');
    }

    public static function emptyLiteral(): self
    {
        return new self('A literal cannot be empty; use Peg::empty() to match nothing.');
    }

    public static function invalidRepeat(int $min, int|null $max): self
    {
        return new self('Invalid repetition {' . $min . ',' . ($max ?? '') . '}.');
    }

    public static function unknownRule(string $name): self
    {
        return new self('Unknown rule "' . $name . '".');
    }

    public static function leftRecursion(string $name): self
    {
        return new self('Rule "' . $name . '" calls itself without consuming anything (left recursion).');
    }
}
