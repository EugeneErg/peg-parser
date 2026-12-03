<?php

declare(strict_types=1);

namespace EugeneErg\PegParser;

use EugeneErg\PegParser\Exceptions\GrammarException;
use EugeneErg\PegParser\Expressions\Expression;
use EugeneErg\PegParser\Expressions\Reference;

use function is_array;

/**
 * Named rules and the rule a parse starts from.
 */
final readonly class Grammar
{
    /**
     * @param array<string, Expression> $rules rules by name; Peg::ref() refers to them
     * @param string $start the rule the whole subject must match
     * @param bool $memoize remember every rule result by offset (packrat): linear time on any grammar,
     *                      at the cost of memory; not needed when the grammar rarely backtracks
     *
     * @throws GrammarException a rule is missing
     */
    public function __construct(
        public array $rules,
        public string $start,
        public bool $memoize = false,
    ) {
        if (!isset($rules[$start])) {
            throw GrammarException::unknownRule($start);
        }

        foreach ($rules as $rule) {
            $this->checkReferences($rule);
        }
    }

    public function rule(string $name): Expression
    {
        return $this->rules[$name] ?? throw GrammarException::unknownRule($name);
    }

    private function checkReferences(Expression $expression): void
    {
        if ($expression instanceof Reference) {
            if (!isset($this->rules[$expression->name])) {
                throw GrammarException::unknownRule($expression->name);
            }

            return;
        }

        foreach (get_object_vars($expression) as $value) {
            foreach (is_array($value) ? $value : [$value] as $item) {
                if ($item instanceof Expression) {
                    $this->checkReferences($item);
                }
            }
        }
    }
}
