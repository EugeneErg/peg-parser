<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Exceptions;

use LogicException;

use function count;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * The subject does not match the grammar. Says where, and what was expected there.
 */
final class ParseException extends LogicException
{
    /**
     * @param int $lineNumber from 1
     * @param int $column from 1, in characters
     * @param int $offset from 0, in characters
     * @param int $byteOffset from 0, in bytes
     * @param list<string> $expected what the grammar could accept at this place
     */
    public function __construct(
        string $message,
        public readonly int $lineNumber,
        public readonly int $column,
        public readonly int $offset,
        public readonly int $byteOffset,
        public readonly array $expected = [],
    ) {
        parent::__construct($message);
    }

    public static function invalidUtf8(): self
    {
        return new self('The subject is not valid UTF-8.', 1, 1, 0, 0);
    }

    /**
     * @param list<string> $expected
     */
    public static function at(string $subject, int $byteOffset, array $expected): self
    {
        $before = substr($subject, 0, $byteOffset);
        $lineStart = strrpos($before, "\n");
        $line = substr_count($before, "\n") + 1;
        $column = self::length($lineStart === false ? $before : substr($before, $lineStart + 1)) + 1;

        $found = preg_match('{\\G.}su', $subject, $match, 0, $byteOffset) === 1
            ? json_encode($match[0], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)
            : 'end of input';

        $message = 'Unexpected ' . $found . ' at line ' . $line . ', column ' . $column;

        if ($expected !== []) {
            $message .= ', expected ' . self::list($expected);
        }

        return new self($message . '.', $line, $column, self::length($before), $byteOffset, $expected);
    }

    private static function length(string $text): int
    {
        return (int) preg_match_all('{.}su', $text);
    }

    /**
     * @param list<string> $items
     */
    private static function list(array $items): string
    {
        $last = array_pop($items);

        return count($items) === 0 ? (string) $last : implode(', ', $items) . ' or ' . $last;
    }
}
