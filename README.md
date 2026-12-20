# peg-parser

Parsing expression grammars ([PEG](https://en.wikipedia.org/wiki/Parsing_expression_grammar)) for PHP.
A grammar is a set of named rules built from a few expressions; the parser turns a string into a tree of
named nodes and tokens, or says where and why it does not match. It is the parser of
[eugene-erg/icu-message-format-parser](https://github.com/EugeneErg/icu-message-format-parser).

```bash
composer require eugene-erg/peg-parser
```

```php
use EugeneErg\PegParser\Grammar;
use EugeneErg\PegParser\Parser;
use EugeneErg\PegParser\Peg;

$grammar = new Grammar(
    rules: [
        'message' => Peg::many(Peg::choice(Peg::ref('argument'), Peg::token('text', Peg::pattern('[^{]++')))),
        'argument' => Peg::node('argument', '{', Peg::token('name', Peg::pattern('\w+')), '}'),
    ],
    start: 'message',
);

$tree = (new Parser($grammar))->parse('Hello, {name}!');
// Node('message', [Token('text', 'Hello, '), Node('argument', [Token('name', 'name')]), Token('text', '!')])
```

**The documentation is at https://eugeneerg.github.io/regular-expression-docs/packages/peg-parser**: the expressions, the tree, errors, speed and a grammar
from a recursive pattern.

## Development

```bash
composer check   # pint, phpstan (level max), phpunit
```
