<?php

declare(strict_types=1);

namespace EugeneErg\PegParser\Expressions;

use EugeneErg\PegParser\Context;
use EugeneErg\PegParser\Exceptions\GrammarException;

use function strlen;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Exactly this text.
 */
final readonly class Literal implements Expression
{
    private int $length;

    public function __construct(public string $text)
    {
        if ($text === '') {
            throw GrammarException::emptyLiteral();
        }

        $this->length = strlen($text);
    }

    public function match(Context $context, int $offset): int
    {
        if ($offset + $this->length <= $context->length
            && substr_compare($context->subject, $this->text, $offset, $this->length) === 0) {
            return $offset + $this->length;
        }

        $context->fail($offset, $this->describe());

        return -1;
    }

    public function describe(): string
    {
        return json_encode($this->text, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }
}
