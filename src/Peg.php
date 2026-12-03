<?php

declare(strict_types=1);

namespace EugeneErg\PegParser;

use EugeneErg\PegParser\Expressions\Choice;
use EugeneErg\PegParser\Expressions\Expected;
use EugeneErg\PegParser\Expressions\Expression;
use EugeneErg\PegParser\Expressions\Literal;
use EugeneErg\PegParser\Expressions\Lookahead;
use EugeneErg\PegParser\Expressions\NodeExpression;
use EugeneErg\PegParser\Expressions\Pattern;
use EugeneErg\PegParser\Expressions\Reference;
use EugeneErg\PegParser\Expressions\Repeat;
use EugeneErg\PegParser\Expressions\Sequence;
use EugeneErg\PegParser\Expressions\TokenExpression;

use function count;
use function is_string;

/**
 * Short constructors of parsing expressions.
 *
 * Wherever an expression is expected a string may be given: it is a literal.
 */
final class Peg
{
    /**
     * Exactly this text: "abc".
     */
    public static function literal(string $text): Literal
    {
        return new Literal($text);
    }

    /**
     * A PCRE pattern without delimiters, matched at the current place: [a-z]+.
     *
     * @param string $flags PCRE flags besides "u" (always on), e.g. "i"
     */
    public static function pattern(string $pattern, string $flags = ''): Pattern
    {
        return new Pattern($pattern, $flags);
    }

    /**
     * Any one character: ".".
     */
    public static function any(): Pattern
    {
        return new Pattern('.', 's');
    }

    /**
     * The end of the subject: !.
     */
    public static function end(): Expected
    {
        return new Expected('end of input', new Lookahead(self::any(), true));
    }

    /**
     * Matches nothing, always succeeds.
     */
    public static function empty(): Sequence
    {
        return new Sequence();
    }

    /**
     * a b c.
     */
    public static function seq(Expression|string ...$expressions): Sequence
    {
        return new Sequence(...self::all($expressions));
    }

    /**
     * a / b / c: the first that matches.
     */
    public static function choice(Expression|string ...$expressions): Choice
    {
        return new Choice(...self::all($expressions));
    }

    /**
     * a*.
     */
    public static function many(Expression|string ...$expressions): Repeat
    {
        return new Repeat(self::one($expressions));
    }

    /**
     * a+.
     */
    public static function some(Expression|string ...$expressions): Repeat
    {
        return new Repeat(self::one($expressions), 1);
    }

    /**
     * a?.
     */
    public static function optional(Expression|string ...$expressions): Repeat
    {
        return new Repeat(self::one($expressions), 0, 1);
    }

    /**
     * a{min,max}.
     */
    public static function repeat(Expression|string $expression, int $min, int|null $max = null): Repeat
    {
        return new Repeat(self::expression($expression), $min, $max);
    }

    /**
     * &a: a must follow, nothing is consumed.
     */
    public static function and(Expression|string ...$expressions): Lookahead
    {
        return new Lookahead(self::one($expressions));
    }

    /**
     * !a: a must not follow, nothing is consumed.
     */
    public static function not(Expression|string ...$expressions): Lookahead
    {
        return new Lookahead(self::one($expressions), true);
    }

    /**
     * The rule of the grammar with this name.
     */
    public static function ref(string $rule): Reference
    {
        return new Reference($rule);
    }

    /**
     * A Node with this name around what the expressions produce.
     */
    public static function node(string $name, Expression|string ...$expressions): NodeExpression
    {
        return new NodeExpression($name, self::one($expressions));
    }

    /**
     * A Token with this name: the text the expression matched, or $value.
     * The named groups of a pattern go to Token::$groups.
     */
    public static function token(string $name, Expression|string $expression, string|null $value = null): TokenExpression
    {
        return new TokenExpression($name, self::expression($expression), $value);
    }

    /**
     * In errors, "expected $description" instead of the terminals inside.
     */
    public static function expected(string $description, Expression|string ...$expressions): Expected
    {
        return new Expected($description, self::one($expressions));
    }

    private static function expression(Expression|string $expression): Expression
    {
        return is_string($expression) ? new Literal($expression) : $expression;
    }

    /**
     * @param array<Expression|string> $expressions
     *
     * @return list<Expression>
     */
    private static function all(array $expressions): array
    {
        return array_values(array_map(self::expression(...), $expressions));
    }

    /**
     * @param array<Expression|string> $expressions
     */
    private static function one(array $expressions): Expression
    {
        $all = self::all($expressions);

        return count($all) === 1 ? $all[0] : new Sequence(...$all);
    }
}
