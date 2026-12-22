<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Scanner;

/**
 * Navigation over one file's tokens: significant neighbours, bracket matching,
 * attribute groups and comma-separated lists.
 *
 * The ids are a list of their own, and what a scan asks of a token is a lookup
 * in a table of ids. A method call per token cost more than tokenizing
 * (ADR-013).
 *
 * Every method that consumes tokens returns the index of the last token it
 * consumed, so a caller's loop increment lands on the first unconsumed one —
 * the invariant that keeps terminators from being skipped (ADR-001, addendum).
 *
 * @internal Shared by FileScanner, ImportTable and ClassBodyParser.
 */
final readonly class TokenStream
{
    /** The id of a one-character token is its byte. */
    public const int COMMA = 44;
    public const int SEMICOLON = 59;
    public const int EQUALS = 61;
    public const int BRACE_OPEN = 123;
    public const int BRACE_CLOSE = 125;

    /** Names as written in source: short, qualified, fully qualified, relative. */
    public const array NAMES = [T_STRING => true, T_NAME_QUALIFIED => true, T_NAME_FULLY_QUALIFIED => true, T_NAME_RELATIVE => true];

    /**
     * The end of the first `class Name … {`, past the comments and strings that
     * mention one.
     */
    private const string HEADER = <<<'REGEX'
        ~(?: /\*.*?\*/ | (?: // | \#(?!\[) )[^\n]*+
            | '[^'\\]*+(?:\\.[^'\\]*+)*+' | "[^"\\]*+(?:\\.[^"\\]*+)*+"
        )(*SKIP)(*FAIL)
        | \b(?:class|interface|trait|enum)\s+[a-z_\x80-\xff][^{]*+\{\K~xsi
        REGEX;

    /** What PhpToken::isIgnorable() answers true for. */
    private const array IGNORABLE = [T_WHITESPACE => true, T_COMMENT => true, T_DOC_COMMENT => true, T_OPEN_TAG => true];

    /** `( [ {` open and `) ] }` close; `#[` closes with `]`, and the `{` of string interpolation with `}`. */
    private const array NESTING = [
        40 => 1, 91 => 1, self::BRACE_OPEN => 1, T_ATTRIBUTE => 1, T_CURLY_OPEN => 1, T_DOLLAR_OPEN_CURLY_BRACES => 1,
        41 => -1, 93 => -1, self::BRACE_CLOSE => -1,
    ];

    /**
     * @param list<int>       $ids
     * @param list<\PhpToken> $tokens
     */
    private function __construct(
        public array $ids,
        private array $tokens,
    ) {}

    public static function of(string $source): self
    {
        /** @var list<\PhpToken> $tokens PhpToken::tokenize() returns a list; the stub declares array<static>. */
        $tokens = \PhpToken::tokenize($source);

        /** @var list<int> $ids */
        $ids = array_column($tokens, 'id');

        return new self($ids, $tokens);
    }

    /**
     * The tokens up to the body of the first type, which cost a tenth of the
     * file's. Null when the text does not tell where the body opens: a pattern
     * is a guess about PHP code, and the caller reads the whole file then.
     */
    public static function ofHeader(string $source): ?self
    {
        if (preg_match(pattern: self::HEADER, subject: $source, matches: $match, flags: PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $header = substr(string: $source, offset: 0, length: $match[0][1]);

        // PHP warns about a comment that is left open.
        if ((int) strrpos($header, '/*') > (int) strrpos($header, '*/')) {
            return null;
        }

        $stream = self::of($header);

        return array_slice($stream->ids, -1) === [self::BRACE_OPEN] ? $stream : null;
    }

    public function text(int $index): string
    {
        return $this->tokens[$index]->text;
    }

    /** Whitespace, a comment or the opening tag. */
    public function isIgnorable(int $index): bool
    {
        return isset(self::IGNORABLE[$this->ids[$index]]);
    }

    /**
     * Index of the nearest non-whitespace, non-comment token in the given direction.
     *
     * @param -1|1 $direction
     */
    public function significantIndex(int $from, int $direction): ?int
    {
        for ($i = $from + $direction; isset($this->ids[$i]); $i += $direction) {
            if (!$this->isIgnorable($i)) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Index of the bracket closing the one at $open; the last index when the file is truncated.
     */
    public function closing(int $open): int
    {
        $ids = $this->ids;
        $depth = 0;

        for ($i = $open; isset($ids[$i]); $i++) {
            if (!isset(self::NESTING[$ids[$i]])) {
                continue;
            }

            $depth += self::NESTING[$ids[$i]];
            if ($depth === 0) {
                return $i;
            }
        }

        return count($ids) - 1;
    }

    /**
     * Index of the `;` ending the declaration that starts after $from, or of the
     * `}` closing its body — whichever comes first at the declaration's own level.
     */
    public function declarationEnd(int $from): int
    {
        $depth = 0;
        for ($i = $from + 1; isset($this->ids[$i]); $i++) {
            $id = $this->ids[$i];
            if ($depth === 0 && $id === self::SEMICOLON) {
                return $i;
            }

            if ($depth === 0 && $id === self::BRACE_OPEN) {
                return $this->closing($i);
            }

            $depth += self::NESTING[$id] ?? 0;
        }

        return count($this->ids) - 1;
    }

    /**
     * One attribute group `#[A, B(...)]` from its `#[` token.
     *
     * @return array{0: list<string>, 1: int} top-level names as written, and the index of the closing `]`
     */
    public function attributeGroup(int $open): array
    {
        $close = $this->closing($open);
        $names = [];

        foreach ($this->commaSeparated($open, $close) as [$start, $end]) {
            $first = $this->significantIndex($start - 1, 1);
            if ($first !== null && $first <= $end && isset(self::NAMES[$this->ids[$first]])) {
                $names[] = $this->tokens[$first]->text;
            }
        }

        return [$names, $close];
    }

    /**
     * Token ranges between the brackets at $open and $close, split on the commas
     * of that level — never on commas nested inside arguments or arrays.
     *
     * @return list<array{0: int, 1: int}>
     */
    public function commaSeparated(int $open, int $close): array
    {
        $ranges = [];
        $start = $open + 1;
        $depth = 0;

        for ($i = $open + 1; $i < $close; $i++) {
            $id = $this->ids[$i];
            $depth += self::NESTING[$id] ?? 0;
            if ($depth === 0 && $id === self::COMMA) {
                $ranges[] = [$start, $i - 1];
                $start = $i + 1;
            }
        }

        if ($start < $close) {
            $ranges[] = [$start, $close - 1];
        }

        return $ranges;
    }

    /** 1 for a token that opens a level, -1 for one that closes it, 0 for any other. */
    public function nesting(int $index): int
    {
        return self::NESTING[$this->ids[$index]] ?? 0;
    }
}
