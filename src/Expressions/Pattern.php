<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;
use EugeneErg\PegParser\Exceptions\GrammarException;

use function is_string;
use function strlen;

use const PREG_UNMATCHED_AS_NULL;

/**
 * A PCRE pattern matched at the current offset (anchored with \G).
 *
 * The pattern is written without delimiters; any character may be used in it.
 * The "u" flag is always on, so the subject is read as UTF-8.
 *
 * A pattern that hits a PCRE limit (backtracking, JIT stack) throws instead of failing quietly.
 * Long runs are cheapest with possessive quantifiers: [^'{]*+ rather than (?:[^'{]|…)+.
 */
final readonly class Pattern implements Expression
{
    private const DELIMITER = "\x01";

    private string $regex;

    /**
     * @param string $flags PCRE flags besides "u", e.g. "i" or "s"
     *
     * @throws GrammarException the pattern does not compile
     */
    public function __construct(public string $pattern, public string $flags = '')
    {
        if (str_contains($pattern, self::DELIMITER)) {
            throw GrammarException::invalidPattern($pattern, 'the character \\x01 is reserved, write it as \\x01');
        }

        if (preg_match('{\\A[imsxADSUXJn]*\\z}', $flags) !== 1) {
            throw GrammarException::invalidPattern($pattern, 'unknown flags "' . $flags . '"');
        }

        $this->regex = self::DELIMITER . '\\G(?:' . $pattern . ')' . self::DELIMITER . 'u' . str_replace('u', '', $flags);

        // Compile now: a broken pattern is an error in the grammar, not a failed match.
        set_error_handler(static fn (): bool => true);

        try {
            $compiled = preg_match($this->regex, '');
        } finally {
            restore_error_handler();
        }

        if ($compiled === false) {
            throw GrammarException::invalidPattern($pattern, preg_last_error_msg());
        }
    }

    public function match(Context $context, int $offset): int
    {
        $result = preg_match($this->regex, $context->subject, $match, 0, $offset);

        if ($result === 1) {
            return $offset + strlen($match[0]);
        }

        if ($result === false) {
            throw GrammarException::matchFailed($this->pattern, $offset, preg_last_error_msg());
        }

        $context->fail($offset, $this->describe());

        return -1;
    }

    /**
     * Like match(), and gives the named groups that took part in the match.
     *
     * @param array<string, string> $groups
     */
    public function matchGroups(Context $context, int $offset, array &$groups): int
    {
        $result = preg_match($this->regex, $context->subject, $match, PREG_UNMATCHED_AS_NULL, $offset);

        if ($result === false) {
            throw GrammarException::matchFailed($this->pattern, $offset, preg_last_error_msg());
        }

        if ($result === 1) {
            $groups = [];

            foreach ($match as $key => $value) {
                if (is_string($key) && $value !== null) {
                    $groups[$key] = $value;
                }
            }

            return $offset + strlen((string) $match[0]);
        }

        $context->fail($offset, $this->describe());

        return -1;
    }

    public function describe(): string
    {
        return '/' . $this->pattern . '/';
    }
}
