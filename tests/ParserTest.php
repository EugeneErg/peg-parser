<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\PegParser\Exceptions\GrammarException;
use EugeneErg\PegParser\Exceptions\ParseException;
use EugeneErg\PegParser\Expressions\Expression;
use EugeneErg\PegParser\Grammar;
use EugeneErg\PegParser\Nodes\Node;
use EugeneErg\PegParser\Nodes\Token;
use EugeneErg\PegParser\Parser;
use EugeneErg\PegParser\Peg;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function ini_get;

/**
 * @internal
 */
final class ParserTest extends TestCase
{
    #[Test]
    public function buildsNodesAndTokens(): void
    {
        $result = $this->parse(
            ['sum' => Peg::seq(Peg::token('number', Peg::pattern('\\d+')), Peg::many(Peg::node('add', '+', Peg::token('number', Peg::pattern('\\d+')))))],
            'sum',
            '1+22+333',
        );

        $this->assertSame('sum', $result->name);
        $this->assertSame('1+22+333', $result->text);
        $this->assertSame(['number', 'add', 'add'], $this->names($result->children));
        $add = $result->children[2];
        $this->assertInstanceOf(Node::class, $add);
        $this->assertSame('+333', $add->text);
        $this->assertSame(4, $add->offset);
        $number = $add->get('number');
        $this->assertInstanceOf(Token::class, $number);
        $this->assertSame('333', $number->value);
        $this->assertSame(5, $number->offset);
    }

    #[Test]
    public function plainTerminalsProduceNothing(): void
    {
        $result = $this->parse(['list' => Peg::seq('[', Peg::token('item', Peg::pattern('\\w+')), ']')], 'list', '[a]');

        $this->assertSame(['item'], $this->names($result->children));
    }

    #[Test]
    public function tokenKeepsNamedGroupsAndCanHaveItsOwnValue(): void
    {
        $result = $this->parse(
            ['count' => Peg::seq(
                Peg::token('range', Peg::pattern('\\{(?<from>\\d+)(?:,(?<to>\\d+))?\\}')),
                Peg::optional(Peg::token('lazy', '?', 'yes')),
            )],
            'count',
            '{2}?',
        );

        $range = $result->get('range');
        $this->assertInstanceOf(Token::class, $range);
        $this->assertSame(['from' => '2'], $range->groups);
        $lazy = $result->get('lazy');
        $this->assertInstanceOf(Token::class, $lazy);
        $this->assertSame('yes', $lazy->value);
        $this->assertSame('?', $lazy->text);
    }

    #[Test]
    public function choiceIsOrderedAndRepetitionIsGreedy(): void
    {
        $grammar = ['q' => Peg::many(Peg::choice(
            Peg::token('lazy', Peg::pattern('[*+?]\\?')),
            Peg::token('greedy', Peg::pattern('[*+?]')),
            Peg::token('char', Peg::pattern('[a-z]')),
        ))];

        $this->assertSame(['char', 'lazy', 'char', 'greedy'], $this->names($this->parse($grammar, 'q', 'a*?b+')->children));
    }

    #[Test]
    public function lookaheadConsumesNothing(): void
    {
        $grammar = ['words' => Peg::many(Peg::choice(
            Peg::seq(Peg::and('x'), Peg::token('x-word', Peg::pattern('\\w+'))),
            Peg::seq(Peg::not('x'), Peg::token('word', Peg::pattern('\\w+'))),
            Peg::pattern(' '),
        ))];

        $this->assertSame(['x-word', 'word'], $this->names($this->parse($grammar, 'words', 'xa ya')->children));
    }

    #[Test]
    public function failedAlternativesLeaveNoOutput(): void
    {
        $grammar = ['s' => Peg::choice(
            Peg::seq(Peg::token('a', 'a'), Peg::token('b', 'b'), 'x'),
            Peg::seq(Peg::token('a2', 'a'), Peg::token('b2', 'b')),
        )];

        $this->assertSame(['a2', 'b2'], $this->names($this->parse($grammar, 's', 'ab')->children));
    }

    #[Test]
    public function rulesAreRecursive(): void
    {
        $grammar = [
            'group' => Peg::node('group', '(', Peg::many(Peg::choice(Peg::ref('group'), Peg::token('char', Peg::pattern('[a-z]')))), ')'),
        ];

        $result = $this->parse($grammar, 'group', '(a(b(c))d)');
        $outer = $result->children[0];
        $this->assertInstanceOf(Node::class, $outer);
        $this->assertSame(['char', 'group', 'char'], $this->names($outer->children));
    }

    #[Test]
    public function memoizedParseGivesTheSameTree(): void
    {
        $rules = [
            'list' => Peg::many(Peg::choice(Peg::seq(Peg::ref('item'), '!'), Peg::seq(Peg::ref('item'), '?'))),
            'item' => Peg::node('item', Peg::token('word', Peg::pattern('[a-z]+'))),
        ];

        $plain = (new Parser(new Grammar($rules, 'list')))->parse('ab?cd!');
        $memo = (new Parser(new Grammar($rules, 'list', true)))->parse('ab?cd!');

        $this->assertEquals($plain, $memo);
    }

    #[Test]
    public function repetitionOfAnEmptyMatchStops(): void
    {
        $result = $this->parse(['s' => Peg::seq(Peg::many(Peg::optional('x')), Peg::token('rest', Peg::pattern('.*')))], 's', 'abc');

        $this->assertSame(['rest'], $this->names($result->children));
    }

    #[Test]
    public function repeatCountsTimes(): void
    {
        $grammar = ['s' => Peg::seq(Peg::repeat(Peg::token('d', Peg::pattern('\\d')), 2, 3), Peg::end())];

        $this->assertCount(3, $this->parse($grammar, 's', '123')->children);
        $this->expectException(ParseException::class);
        $this->parse($grammar, 's', '1');
    }

    #[Test]
    public function patternsMayUseAnyCharacter(): void
    {
        $grammar = ['s' => Peg::many(Peg::token('t', Peg::pattern('[{}/#~]|\\{\\d+\\}')))];

        $this->assertCount(5, $this->parse($grammar, 's', '{}/#~')->children);
    }

    #[Test]
    public function readsUtf8(): void
    {
        $result = $this->parse(['s' => Peg::many(Peg::token('c', Peg::pattern('.')))], 's', 'яё😀');

        $this->assertSame(['я', 'ё', '😀'], array_map(static fn (Node|Token $t): string => $t instanceof Token ? $t->value : '', $result->children));
    }

    /**
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('provideReportsTheFurthestFailureCases')]
    public function reportsTheFurthestFailure(string $subject, int $line, int $column, array $expected, string $message): void
    {
        $grammar = [
            'list' => Peg::seq('[', Peg::many(Peg::ref('item'), Peg::optional(',')), ']'),
            'item' => Peg::expected('a word', Peg::pattern('\\s*[a-zа-я]+\\s*')),
        ];

        try {
            $this->parse($grammar, 'list', $subject);
            self::fail('No exception.');
        } catch (ParseException $exception) {
            $this->assertSame($line, $exception->lineNumber);
            $this->assertSame($column, $exception->column);
            $this->assertSame($expected, $exception->expected);
            $this->assertSame($message, $exception->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string, int, int, list<string>, string}>
     */
    public static function provideReportsTheFurthestFailureCases(): iterable
    {
        yield 'missing start' => ['a]', 1, 1, ['"["'], 'Unexpected "a" at line 1, column 1, expected "[".'];

        yield 'bad item' => ["[ab,\nцв,1]", 2, 4, ['a word', '"]"'], 'Unexpected "1" at line 2, column 4, expected a word or "]".'];

        yield 'unclosed' => ['[ab', 1, 4, ['","', 'a word', '"]"'], 'Unexpected end of input at line 1, column 4, expected ",", a word or "]".'];

        yield 'trailing text' => ['[a]b', 1, 4, ['end of input'], 'Unexpected "b" at line 1, column 4, expected end of input.'];
    }

    #[Test]
    public function rejectsInvalidUtf8(): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('The subject is not valid UTF-8.');
        $this->parse(['s' => Peg::any()], 's', "\xff");
    }

    #[Test]
    public function matchesWithoutBuildingErrors(): void
    {
        $parser = new Parser(new Grammar(['s' => Peg::pattern('\\d+')], 's'));

        $this->assertTrue($parser->matches('123'));
        $this->assertFalse($parser->matches('12a'));
        $this->assertFalse($parser->matches("\xff"));
    }

    #[Test]
    public function rejectsABrokenPattern(): void
    {
        $this->expectException(GrammarException::class);
        $this->expectExceptionMessage('Invalid pattern /[a-/');
        Peg::pattern('[a-');
    }

    #[Test]
    public function throwsWhenAPatternHitsAPcreLimit(): void
    {
        $parser = new Parser(new Grammar(['s' => Peg::pattern('(?:a|b)+c')], 's'));
        $jit = (string) ini_get('pcre.jit');
        $limit = (string) ini_get('pcre.backtrack_limit');
        ini_set('pcre.jit', '0');
        ini_set('pcre.backtrack_limit', '100');

        try {
            $parser->parse(str_repeat('ab', 1_000) . 'c');
            self::fail('No exception.');
        } catch (GrammarException $exception) {
            $this->assertStringContainsString('could not be matched at byte 0', $exception->getMessage());
        } finally {
            ini_set('pcre.jit', $jit);
            ini_set('pcre.backtrack_limit', $limit);
        }
    }

    #[Test]
    public function possessivePatternsReadLongRuns(): void
    {
        $parser = new Parser(new Grammar(['s' => Peg::pattern("[^'{]*+(?:'(?![{}'])[^'{]*+)*+")], 's'));

        $this->assertTrue($parser->matches(str_repeat("Don't stop. ", 50_000)));
    }

    #[Test]
    public function rejectsUnknownFlags(): void
    {
        $this->expectException(GrammarException::class);
        Peg::pattern('a', 'e');
    }

    #[Test]
    public function rejectsAnEmptyLiteral(): void
    {
        $this->expectException(GrammarException::class);
        Peg::literal('');
    }

    #[Test]
    public function rejectsAnUnknownRule(): void
    {
        $this->expectException(GrammarException::class);
        $this->expectExceptionMessage('Unknown rule "missing".');
        new Grammar(['s' => Peg::seq('a', Peg::ref('missing'))], 's');
    }

    #[Test]
    public function rejectsAnUnknownStartRule(): void
    {
        $this->expectException(GrammarException::class);
        new Grammar(['s' => Peg::any()], 'start');
    }

    #[Test]
    public function rejectsAnInvalidRepeat(): void
    {
        $this->expectException(GrammarException::class);
        Peg::repeat('a', 3, 2);
    }

    #[Test]
    public function catchesLeftRecursion(): void
    {
        $this->expectException(GrammarException::class);
        $this->expectExceptionMessage('Rule "e" calls itself without consuming anything (left recursion).');
        $this->parse(['e' => Peg::choice(Peg::seq(Peg::ref('e'), '+', 'a'), 'a')], 'e', 'a+a');
    }

    #[Test]
    public function longInputIsLinear(): void
    {
        $grammar = ['s' => Peg::many(Peg::choice(Peg::token('text', Peg::pattern('[^{]+')), Peg::node('object', '{', Peg::token('name', Peg::pattern('\\w+')), '}')))];
        $parser = new Parser(new Grammar($grammar, 's'));
        $small = str_repeat('abcd{x}fghi', 2_000);
        $large = str_repeat('abcd{x}fghi', 20_000);

        $start = hrtime(true);
        $parser->parse($small);
        $smallTime = hrtime(true) - $start;
        $start = hrtime(true);
        $result = $parser->parse($large);
        $largeTime = hrtime(true) - $start;

        // text, object, text … : the text between two objects is one token
        $this->assertCount(40_001, $result->children);
        // ten times the input: far below a hundred times the time
        $this->assertLessThan(40 * max($smallTime, 1), $largeTime);
    }

    /**
     * @param array<string, Expression> $rules
     */
    private function parse(array $rules, string $start, string $subject): Node
    {
        return (new Parser(new Grammar($rules, $start)))->parse($subject);
    }

    /**
     * @param list<Node|Token> $items
     *
     * @return list<string>
     */
    private function names(array $items): array
    {
        return array_map(static fn (Node|Token $item): string => $item->name, $items);
    }
}
