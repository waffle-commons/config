<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Config\Trait;

use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Waffle\Commons\Config\Trait\ParserTrait;
use WaffleTests\Commons\Config\AbstractTestCase as TestCase;
use WaffleTests\Commons\Config\Fixture\ParserTraitUser;

#[CoversTrait(ParserTrait::class)]
final class ParserTraitTest extends TestCase
{
    /**
     * @deprecated since 0.1.0-beta8: tests the deprecated ParserTrait (B15); removed with it in 1.0.0-RC1
     */
    #[IgnoreDeprecations]
    public function testAClassThatUsesTheTraitIsToldAndStillParsesValues(): void
    {
        $this->expectUserDeprecationMessageMatches('/ParserTrait.* is deprecated since 0\.1\.0-beta8/');

        $parser = new ParserTraitUser();

        static::assertSame('true', $parser->parseValue('"true"'));
        static::assertSame('12', $parser->parseValue("'12'"));
        static::assertTrue($parser->parseValue('TRUE'));
        static::assertFalse($parser->parseValue('false'));
        static::assertNull($parser->parseValue('~'));
        static::assertNull($parser->parseValue(''));
        static::assertSame(12, $parser->parseValue('12'));
        static::assertSame(1.5, $parser->parseValue('1.5'));
        static::assertSame('waffle', $parser->parseValue('waffle'));
    }
}
