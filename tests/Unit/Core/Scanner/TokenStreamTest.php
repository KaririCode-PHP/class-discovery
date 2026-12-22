<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Scanner;

use KaririCode\ClassDiscovery\Core\Scanner\TokenStream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TokenStreamTest extends TestCase
{
    /** @return iterable<string, array{string, string}> The source up to the body, and the rest */
    public static function headers(): iterable
    {
        yield 'a class' => ['<?php class A extends B {', ' function f() {} }'];
        yield 'past a comment' => ['<?php /* class A { */ class B {', '}'];
        yield 'past strings' => ["<?php \$a = 'class A {' . \"class A {\"; enum B: int {", '}'];
        yield 'a hash that opens an attribute' => ["<?php #[A]\nclass B {", '}'];
    }

    #[Test]
    #[DataProvider('headers')]
    public function theHeaderEndsWhereTheBodyOpens(string $header, string $rest): void
    {
        $stream = TokenStream::ofHeader($header . $rest);

        self::assertInstanceOf(TokenStream::class, $stream);
        self::assertSame($header, implode('', array_map($stream->text(...), array_keys($stream->ids))));
    }

    /** @return iterable<string, array{string}> */
    public static function uncertain(): iterable
    {
        yield 'no type' => ['<?php return 1;'];
        yield 'the brace is in a line comment' => ["<?php class A // {\n extends B {}"];
        yield 'the brace is in a comment' => ['<?php class A /* { */ extends B {}'];
        yield 'something looks like a comment left open' => ["<?php \$a = 'src/*.php'; class A {}"];
    }

    #[Test]
    #[DataProvider('uncertain')]
    public function whereTheTextDoesNotTellThereIsNoHeader(string $source): void
    {
        self::assertNull(TokenStream::ofHeader($source));
    }

    #[Test]
    public function aBracketThatNothingClosesReachesTheLastToken(): void
    {
        $stream = TokenStream::of('<?php f([1, 2)');

        self::assertSame(count($stream->ids) - 1, $stream->closing(2));
        self::assertSame(count($stream->ids) - 1, $stream->declarationEnd(1));
    }

    #[Test]
    public function commasOfAnInnerLevelSeparateNothing(): void
    {
        $stream = TokenStream::of('<?php f(a, [b, c], "{$d}, e",)');
        $parts = [];

        foreach ($stream->commaSeparated(2, $stream->closing(2)) as [$start, $end]) {
            $parts[] = implode('', array_map($stream->text(...), range($start, $end)));
        }

        self::assertSame(['a', ' [b, c]', ' "{$d}, e"'], $parts);
    }
}
