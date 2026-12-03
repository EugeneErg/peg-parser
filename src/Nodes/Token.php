<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Nodes;

/**
 * A named piece of text.
 */
final readonly class Token
{
    /**
     * @param string $value the matched text, or the value the grammar gave the token
     * @param string $text the matched part of the subject
     * @param int $offset where it starts, in bytes from 0
     * @param array<string, string> $groups named groups of the token's pattern that took part in the match
     */
    public function __construct(
        public string $name,
        public string $value,
        public string $text,
        public int $offset,
        public array $groups = [],
    ) {
    }
}
