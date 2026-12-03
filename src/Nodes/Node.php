<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Nodes;

/**
 * A named part of the subject with what was found inside it.
 */
final readonly class Node
{
    /**
     * @param list<Node|Token> $children the nodes and tokens found inside, in order
     * @param string $text the matched part of the subject
     * @param int $offset where it starts, in bytes from 0
     */
    public function __construct(
        public string $name,
        public array $children,
        public string $text,
        public int $offset,
    ) {
    }

    /**
     * The first child with this name, or null.
     */
    public function get(string $name): self|Token|null
    {
        foreach ($this->children as $child) {
            if ($child->name === $name) {
                return $child;
            }
        }

        return null;
    }

    /**
     * Every child with this name.
     *
     * @return list<Node|Token>
     */
    public function all(string $name): array
    {
        $result = [];

        foreach ($this->children as $child) {
            if ($child->name === $name) {
                $result[] = $child;
            }
        }

        return $result;
    }
}
