<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Scanner;

use KaririCode\ClassDiscovery\Contract\CacheStrategy;
use KaririCode\ClassDiscovery\Contract\ClassFilter;
use KaririCode\ClassDiscovery\Contract\DiscoveryResult as DiscoveryResultContract;
use KaririCode\ClassDiscovery\Contract\Scanner as ScannerContract;
use KaririCode\ClassDiscovery\Core\Filter\SourceFilter;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
use KaririCode\ClassDiscovery\Enum\AttributeTarget;
use KaririCode\ClassDiscovery\Exception\PathNotFoundException;
use KaririCode\ClassDiscovery\Exception\ScanLimitExceededException;

/**
 * Lists the classes, interfaces, traits and enums that PHP files declare,
 * without loading them.
 *
 * Tokenizes with PhpToken::tokenize() — the object form of token_get_all() —
 * and never loads or executes the scanned code. This is the core engine composed
 * by AttributeScanner, DirectoryScanner and ReflectionScanner (ADR-005).
 *
 * Parsing is anchored on the declaration keyword: the first top-level
 * `class`/`interface`/`trait`/`enum` followed by a name. Names (parent, interfaces,
 * attributes) are resolved to FQCNs with PHP's own compile-time rules — imports,
 * aliases, groups, relative and fully qualified names — so token mode reports
 * the same identifiers as reflection mode. Everything the scanner
 * reports is read from the tokens *before* the class body — the preamble
 * (namespace, attributes, modifiers) and the header (`extends`/`implements`) —
 * so members can never leak into class-level metadata.
 *
 * ## Security
 *
 * - Never executes scanned code (token-only parsing)
 * - Max file size and max files per scan are bounded. A file over the size limit,
 *   or one that cannot be read, is left out and named in DiscoveryResult::getErrors()
 * - Paths are resolved with realpath(); symlink policy lives in DirectoryScanner
 *
 * Preconditions: Use paths within caller-selected trust boundaries and file size/count limits; no arbitrary source execution is required.
 *
 * Thread-safety: Filters and cache may be changed; configure before sharing and coordinate cache updates.
 *
 * Side effects: Reads source tokens and optionally writes cache; does not autoload or execute scanned files.
 *
 * References: ADR-001; ADR-012; ADR-013
 *
 * Example:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
 *
 * $directory = sys_get_temp_dir() . '/token-scan-' . bin2hex(random_bytes(8));
 * mkdir($directory, 0700);
 * $file = $directory . '/OrderController.php';
 * try {
 *     file_put_contents($file, '<?php namespace Example; final class OrderController extends \\stdClass {}');
 *     $result = new FileScanner()->scan([$file]);
 *     assert($result->getClass('Example\\OrderController')?->parent === stdClass::class);
 *     assert(!class_exists('Example\\OrderController', false));
 * } finally {
 *     unlink($file);
 *     rmdir($directory);
 * }
 * ```
 *
 * @api
 */
final class FileScanner implements ScannerContract
{
    public const int MAX_FILE_SIZE = 10 * 1024 * 1024;
    public const int MAX_FILES_PER_SCAN = 10_000;

    /** A keyword with a name after it. A file whose text has none declares no type. */
    private const string DECLARATION_TEXT = '~(?:class|interface|trait|enum)[\s/#]~i';

    /** Keywords that open a class-like declaration. */
    private const array DECLARATIONS = [T_CLASS => true, T_INTERFACE => true, T_TRAIT => true, T_ENUM => true];

    /** Modifiers that may precede a class declaration. */
    private const array CLASS_MODIFIERS = [T_FINAL => true, T_ABSTRACT => true, T_READONLY => true];

    /** Tokens that end a statement: anything before them belongs to other code. */
    private const array STATEMENT_BOUNDARIES = [TokenStream::SEMICOLON => true, TokenStream::BRACE_OPEN => true, TokenStream::BRACE_CLOSE => true];

    /** @var list<ClassFilter> */
    private array $filters = [];
    private ?CacheStrategy $cache = null;

    /**
     * @param int  $maxFileSize Maximum file size in bytes to parse (default 10MB)
     * @param int  $maxFiles    Maximum number of files per scan (default 10,000)
     * @param bool $members     Whether to read the body of each type. False leaves `methods`,
     *                          `properties` and `traits` empty and takes less time (SPEC-001 §4)
     */
    public function __construct(
        private readonly int $maxFileSize = self::MAX_FILE_SIZE,
        private readonly int $maxFiles = self::MAX_FILES_PER_SCAN,
        private readonly bool $members = true,
    ) {}

    public function scan(array $paths): DiscoveryResultContract
    {
        $scanner = sprintf('%s#%s#%d#%d', self::class, $this->members ? 'members' : 'header', $this->maxFileSize, $this->maxFiles);
        $cacheKey = ScanCacheKey::of(scanner: $scanner, paths: $paths, filters: $this->filters)->value;
        $cached = $this->cache?->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $startTime = hrtime(true);
        $classes = [];
        $errors = [];
        $fileCount = 0;

        foreach ($this->collectPhpFiles($paths, $errors) as $filePath) {
            if (++$fileCount > $this->maxFiles) {
                throw ScanLimitExceededException::files($fileCount, $this->maxFiles);
            }

            $refusal = $this->refusalOf($filePath);
            if ($refusal !== null) {
                $errors[$filePath] = $refusal;

                continue;
            }

            try {
                $metadata = $this->parseFile($filePath);
                if ($metadata !== null && $this->passesFilters($metadata)) {
                    $classes[$metadata->name] = self::chosen(known: $classes[$metadata->name] ?? $metadata, found: $metadata, errors: $errors);
                }
            } catch (\Throwable $e) {
                // A user-supplied filter that throws must not abort the scan: the
                // failure is reported per file through DiscoveryResult::getErrors().
                $errors[$filePath] = $e->getMessage();
            }
        }

        // The file system gives its entries in an order of its own.
        ksort($classes, SORT_STRING);
        ksort($errors, SORT_STRING);
        $result = new DiscoveryResult(classes: $classes, errors: $errors, scanDuration: (float) (hrtime(true) - $startTime) / 1e9);
        $this->cache?->set($cacheKey, $result);

        return $result;
    }

    public function addFilter(ClassFilter $filter): self
    {
        $this->filters[] = $filter;

        return $this;
    }

    public function setCacheStrategy(CacheStrategy $cache): self
    {
        $this->cache = $cache;

        return $this;
    }

    public function clearCache(): void
    {
        $this->cache?->clear();
    }

    /**
     * Of two files that declare the same class, the one whose path sorts first. The other is an error of the scan.
     *
     * @param array<string, string> $errors
     */
    private static function chosen(ClassMetadata $known, ClassMetadata $found, array &$errors): ClassMetadata
    {
        $order = strcmp($known->filePath, $found->filePath);
        [$kept, $refused] = $order <= 0 ? [$known, $found] : [$found, $known];

        if ($order !== 0) {
            $errors[$refused->filePath] = "Declares {$kept->name}, which {$kept->filePath} declares as well.";
        }

        return $kept;
    }

    private function parseFile(string $filePath): ?ClassMetadata
    {
        $source = file_get_contents($filePath);
        if ($source === false || preg_match(self::DECLARATION_TEXT, $source) !== 1 || !$this->mayPassFilters($source)) {
            return null;
        }

        $stream = $this->members ? null : TokenStream::ofHeader($source);
        $declaration = $stream === null ? null : $this->findDeclaration($stream);

        if ($stream === null || $declaration === null) {
            $stream = TokenStream::of($source);
            $declaration = $this->findDeclaration($stream);
        }

        return $declaration === null ? null : $this->buildMetadata(stream: $stream, declaration: $declaration, filePath: $filePath);
    }

    /**
     * Why the scan leaves a file out before it reads it, or null when it reads it.
     */
    private function refusalOf(string $filePath): ?string
    {
        $size = is_readable($filePath) ? filesize($filePath) : false;

        return match (true) {
            $size === false => 'The file cannot be read.',
            $size > $this->maxFileSize => "File size {$size} exceeds the limit of {$this->maxFileSize} bytes.",
            default => null,
        };
    }

    /**
     * Index of the first class-like declaration keyword, or null when the file declares none.
     */
    private function findDeclaration(TokenStream $stream): ?int
    {
        foreach ($stream->ids as $index => $id) {
            if (isset(self::DECLARATIONS[$id]) && $this->isDeclaration($stream, $index)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * A keyword declares a type only when a name follows it — which rejects
     * `new class {…}`, `new readonly class` and the `Foo::class` constant fetch
     * alike (after `::class` comes an operator or delimiter, never a name).
     */
    private function isDeclaration(TokenStream $stream, int $index): bool
    {
        $next = $stream->significantIndex($index, 1);

        return $next !== null && $stream->ids[$next] === T_STRING;
    }

    private function buildMetadata(TokenStream $stream, int $declaration, string $filePath): ClassMetadata
    {
        $keyword = $stream->ids[$declaration];
        $nameIndex = (int) $stream->significantIndex($declaration, 1);
        $shortName = $stream->text($nameIndex);
        $isInterface = $keyword === T_INTERFACE;

        $imports = ImportTable::at($stream, $declaration);
        $preamble = $this->preamble($stream, $declaration);
        $header = $this->header(stream: $stream, nameIndex: $nameIndex, isInterface: $isInterface, imports: $imports);
        $isReadonly = in_array(T_READONLY, $preamble['modifiers'], true);
        $members = !$this->members || $header['open'] === null
            ? ['methods' => [], 'properties' => [], 'traits' => []]
            : new ClassBodyParser(stream: $stream, imports: $imports, readonlyClass: $isReadonly, interface: $isInterface)->parse($header['open']);

        return new ClassMetadata(
            name: $imports->namespace === '' ? $shortName : $imports->namespace . '\\' . $shortName,
            filePath: $filePath,
            namespace: $imports->namespace,
            shortName: $shortName,
            isFinal: in_array(T_FINAL, $preamble['modifiers'], true),
            isAbstract: in_array(T_ABSTRACT, $preamble['modifiers'], true),
            isReadonly: $isReadonly,
            isInterface: $isInterface,
            isEnum: $keyword === T_ENUM,
            isTrait: $keyword === T_TRAIT,
            interfaces: $header['interfaces'],
            parent: $header['parent'],
            traits: $members['traits'],
            attributes: ClassBodyParser::attributesFrom(
                array_map($imports->resolve(...), $preamble['attributes']),
                AttributeTarget::Class_,
            ),
            methods: $members['methods'],
            properties: $members['properties'],
        );
    }

    /**
     * Attributes and modifiers attached to the declaration. Anything separated
     * from it by a statement boundary belongs to other code and is discarded.
     *
     * @return array{attributes: list<string>, modifiers: list<int>}
     */
    private function preamble(TokenStream $stream, int $declaration): array
    {
        $attributes = [];
        $modifiers = [];

        for ($i = 0; $i < $declaration; $i++) {
            $id = $stream->ids[$i];

            if ($id === T_ATTRIBUTE) {
                [$names, $i] = $stream->attributeGroup($i);
                foreach ($names as $name) {
                    $attributes[] = $name;
                }
            } elseif (isset(self::CLASS_MODIFIERS[$id])) {
                $modifiers[] = $id;
            } elseif (isset(self::STATEMENT_BOUNDARIES[$id])) {
                $attributes = [];
                $modifiers = [];
            }
        }

        return ['attributes' => $attributes, 'modifiers' => $modifiers];
    }

    /**
     * The `extends` / `implements` clauses between the declared name and the body,
     * resolved to fully qualified names. An interface's `extends` lists interfaces
     * (Reflection parity); a class's names its parent.
     *
     * @return array{parent: ?string, interfaces: list<string>, open: ?int} `open` is the body's `{`
     */
    private function header(TokenStream $stream, int $nameIndex, bool $isInterface, ImportTable $imports): array
    {
        $parent = null;
        $interfaces = [];
        $clause = null;

        for ($i = $nameIndex + 1; isset($stream->ids[$i]); $i++) {
            $id = $stream->ids[$i];

            if ($id === TokenStream::BRACE_OPEN) {
                return ['parent' => $parent, 'interfaces' => $interfaces, 'open' => $i];
            }

            if ($id === T_EXTENDS || $id === T_IMPLEMENTS) {
                $clause = $id;
            } elseif ($clause === T_EXTENDS && !$isInterface && isset(TokenStream::NAMES[$id])) {
                $parent = $imports->resolve($stream->text($i));
            } elseif ($clause !== null && isset(TokenStream::NAMES[$id])) {
                $interfaces[] = $imports->resolve($stream->text($i));
            }
        }

        return ['parent' => $parent, 'interfaces' => $interfaces, 'open' => null];
    }

    /**
     * @param array<string> $paths
     *
     * @param array<string, string> $errors
     *
     * @return \Generator<int, string>
     */
    private function collectPhpFiles(array $paths, array &$errors): \Generator
    {
        foreach ($paths as $path) {
            $realPath = realpath($path);
            if ($realPath === false) {
                throw PathNotFoundException::at($path);
            }

            if (is_file($realPath)) {
                if (str_ends_with($realPath, '.php')) {
                    yield $realPath;
                }

                continue;
            }

            yield from $this->phpFilesUnder($realPath, $errors);
        }
    }

    /**
     * @param array<string, string> $errors
     *
     * @return \Generator<int, string>
     */
    private function phpFilesUnder(string $directory, array &$errors): \Generator
    {
        if (!is_readable($directory)) {
            $errors[$directory] = 'Directory is not readable.';
            return;
        }
        /** @var iterable<string> $paths CURRENT_AS_PATHNAME gives strings, where the stub says mixed (E-077) */
        $paths = new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::CURRENT_AS_PATHNAME);
        foreach ($paths as $path) {
            if (str_ends_with($path, '.php') && is_file($path)) {
                $real = realpath($path);
                if ($real !== false) {
                    yield $real;
                }
            } elseif (is_dir($path) && !is_link($path)) {
                yield from $this->phpFilesUnder($path, $errors);
            }
        }
    }

    private function mayPassFilters(string $source): bool
    {
        foreach ($this->filters as $filter) {
            if ($filter instanceof SourceFilter && !$filter->mayAccept($source)) {
                return false;
            }
        }

        return true;
    }

    private function passesFilters(ClassMetadata $metadata): bool
    {
        foreach ($this->filters as $filter) {
            if (!$filter->accept($metadata)) {
                return false;
            }
        }

        return true;
    }
}
