<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Scanner;

use KaririCode\ClassDiscovery\Core\Result\AttributeMetadata;
use KaririCode\ClassDiscovery\Core\Result\MethodMetadata;
use KaririCode\ClassDiscovery\Core\Result\PropertyMetadata;
use KaririCode\ClassDiscovery\Enum\AttributeTarget;
use KaririCode\ClassDiscovery\Enum\Visibility;

/**
 * Reads the members of one class-like body from its tokens: methods, declared
 * and constructor-promoted properties, trait uses, and the attributes of each.
 * This is what lets token mode find a class by an attribute on a method —
 * `#[Route]` on an action, `#[Traced]` on a service method — without loading it.
 *
 * Token mode records what the source states: names, visibility, `static`,
 * `abstract`, `readonly` and resolved attribute names. Declared types stay with
 * ReflectionScanner — methods carry no parameters or return type here, and
 * properties no type. Trait members are not copied into the using class.
 *
 * ```php
 * // illustrative — $stream comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Scanner\ClassBodyParser;
 *
 * $members = new ClassBodyParser($stream, $imports, readonlyClass: false, interface: false)
 *     ->parse($openingBraceIndex);
 * $members['methods']['handle']->hasAttribute('App\\Attribute\\Traced');
 * ```
 *
 * @internal Used by FileScanner; one instance parses one body.
 */
final class ClassBodyParser
{
    private const array MODIFIERS = [
        T_PUBLIC => true, T_PROTECTED => true, T_PRIVATE => true, T_STATIC => true, T_ABSTRACT => true, T_FINAL => true,
        T_READONLY => true, T_VAR => true, T_PUBLIC_SET => true, T_PROTECTED_SET => true, T_PRIVATE_SET => true,
    ];

    /** Tokens that mean something at the level of the members; the rest are types, names and whitespace. */
    private const array MEANINGFUL = self::MODIFIERS + [
        T_ATTRIBUTE => true, T_FUNCTION => true, T_VARIABLE => true, T_USE => true, T_CONST => true, T_CASE => true,
        TokenStream::SEMICOLON => true,
    ];

    /** `,` leads to another property, `;` ends it, `{` opens its hooks, `}` closes a truncated body. */
    private const array PROPERTY_ENDS = [
        TokenStream::COMMA => true, TokenStream::SEMICOLON => true, TokenStream::BRACE_OPEN => true, TokenStream::BRACE_CLOSE => true,
    ];

    /** @var array<string, MethodMetadata> */
    private array $methods = [];

    /** @var array<string, PropertyMetadata> */
    private array $properties = [];

    /** @var list<string> */
    private array $traits = [];

    /** @var list<string> Attributes waiting for the member they decorate */
    private array $attributes = [];

    /** @var list<int> Modifiers waiting for the member they qualify */
    private array $modifiers = [];

    public function __construct(
        private readonly TokenStream $stream,
        private readonly ImportTable $imports,
        private readonly bool $readonlyClass,
        private readonly bool $interface,
    ) {}

    /**
     * Identifiers → metadata, with repeated identifiers flagged and linked.
     *
     * @param list<string> $names Fully qualified attribute names
     *
     * @return array<string, AttributeMetadata>
     */
    public static function attributesFrom(array $names, AttributeTarget $target, ?string $targetName = null): array
    {
        $occurrences = array_count_values($names);
        $attributes = [];
        foreach ($names as $name) {
            $attributes[$name] = new AttributeMetadata(
                name: $name,
                target: $target,
                isRepeated: $occurrences[$name] > 1,
                targetName: $targetName,
                previous: $attributes[$name] ?? null,
            );
        }

        return $attributes;
    }

    /**
     * @return array{methods: array<string, MethodMetadata>, properties: array<string, PropertyMetadata>, traits: list<string>}
     */
    public function parse(int $open): array
    {
        $ids = $this->stream->ids;

        for ($i = $open + 1; isset($ids[$i]) && $ids[$i] !== TokenStream::BRACE_CLOSE; $i++) {
            if (isset(self::MEANINGFUL[$ids[$i]])) {
                $i = $this->member($i, $ids[$i]);
            }
        }

        return ['methods' => $this->methods, 'properties' => $this->properties, 'traits' => $this->traits];
    }

    private function member(int $i, int $id): int
    {
        return match ($id) {
            T_ATTRIBUTE => $this->attributeGroup($i),
            T_FUNCTION => $this->method($i),
            T_VARIABLE => $this->property($i),
            T_USE => $this->traitUse($i),
            T_CONST, T_CASE => $this->reset($this->stream->declarationEnd($i)),
            TokenStream::SEMICOLON => $this->reset($i),
            default => $this->modifier($i, $id),
        };
    }

    private function attributeGroup(int $open): int
    {
        [$names, $close] = $this->stream->attributeGroup($open);
        $this->attributes = [...$this->attributes, ...array_map($this->imports->resolve(...), $names)];

        return $close;
    }

    private function modifier(int $i, int $id): int
    {
        $this->modifiers[] = $id;

        return $i;
    }

    private function method(int $function): int
    {
        $nameIndex = (int) $this->stream->significantIndex($function, 1);
        if ($this->stream->text($nameIndex) === '&') {
            $nameIndex = (int) $this->stream->significantIndex($nameIndex, 1);
        }

        $name = $this->stream->text($nameIndex);
        $open = (int) $this->stream->significantIndex($nameIndex, 1);
        $close = $this->stream->closing($open);

        if (strtolower($name) === '__construct') {
            foreach ($this->stream->commaSeparated($open, $close) as [$start, $end]) {
                $this->promotedProperty($start, $end);
            }
        }

        $this->methods[$name] = new MethodMetadata(
            name: $name,
            visibility: self::visibility($this->modifiers),
            isStatic: in_array(T_STATIC, $this->modifiers, true),
            isAbstract: $this->interface || in_array(T_ABSTRACT, $this->modifiers, true),
            attributes: self::attributesFrom(names: $this->attributes, target: AttributeTarget::Method, targetName: $name),
        );

        return $this->reset($this->stream->declarationEnd($close));
    }

    /**
     * A constructor parameter with a visibility or `readonly` modifier declares a property.
     */
    private function promotedProperty(int $start, int $end): void
    {
        $attributes = [];
        $modifiers = [];

        for ($i = $start; $i <= $end; $i++) {
            $id = $this->stream->ids[$i];
            if ($id === T_ATTRIBUTE) {
                [$names, $i] = $this->stream->attributeGroup($i);
                foreach ($names as $name) {
                    $attributes[] = $this->imports->resolve($name);
                }
            } elseif (isset(self::MODIFIERS[$id])) {
                $modifiers[] = $id;
            } elseif ($id === T_VARIABLE) {
                $this->addPromoted(name: substr($this->stream->text($i), 1), modifiers: $modifiers, attributes: $attributes);

                return;
            }
        }
    }

    /**
     * @param list<int>    $modifiers
     * @param list<string> $attributes
     */
    private function addPromoted(string $name, array $modifiers, array $attributes): void
    {
        if ($modifiers === []) {
            return;
        }

        $this->properties[$name] = new PropertyMetadata(
            name: $name,
            visibility: self::visibility($modifiers),
            isReadonly: $this->readonlyClass || in_array(T_READONLY, $modifiers, true),
            isPromoted: true,
            attributes: self::attributesFrom(names: $attributes, target: AttributeTarget::Property, targetName: $name),
        );
    }

    /**
     * A declared property; `public int $a = 1, $b;` declares two, sharing modifiers
     * and attributes. A hook block `{ get => ...; }` ends the declaration.
     */
    private function property(int $variable): int
    {
        $name = substr($this->stream->text($variable), 1);
        $next = $this->stream->significantIndex($variable, 1);

        $this->properties[$name] = new PropertyMetadata(
            name: $name,
            visibility: self::visibility($this->modifiers),
            isReadonly: $this->readonlyClass || in_array(T_READONLY, $this->modifiers, true),
            isStatic: in_array(T_STATIC, $this->modifiers, true),
            hasDefault: $next !== null && $this->stream->ids[$next] === TokenStream::EQUALS,
            attributes: self::attributesFrom(names: $this->attributes, target: AttributeTarget::Property, targetName: $name),
        );

        return $this->afterProperty($variable);
    }

    private function afterProperty(int $variable): int
    {
        $depth = 0;
        for ($i = $variable + 1; isset($this->stream->ids[$i]); $i++) {
            $id = $this->stream->ids[$i];
            if ($depth === 0 && isset(self::PROPERTY_ENDS[$id])) {
                return match ($id) {
                    TokenStream::COMMA => $i,
                    TokenStream::SEMICOLON => $this->reset($i),
                    TokenStream::BRACE_OPEN => $this->reset($this->stream->closing($i)),
                    default => $i - 1,
                };
            }

            $depth += $this->stream->nesting($i);
        }

        return count($this->stream->ids) - 1;
    }

    private function traitUse(int $use): int
    {
        for ($i = $use + 1; isset($this->stream->ids[$i]); $i++) {
            $id = $this->stream->ids[$i];
            if (isset(TokenStream::NAMES[$id])) {
                $this->traits[] = $this->imports->resolve($this->stream->text($i));
            } elseif ($id === TokenStream::SEMICOLON || $id === TokenStream::BRACE_OPEN) {
                return $this->reset($id === TokenStream::BRACE_OPEN ? $this->stream->closing($i) : $i);
            }
        }

        return count($this->stream->ids) - 1;
    }

    private function reset(int $last): int
    {
        $this->attributes = [];
        $this->modifiers = [];

        return $last;
    }

    /**
     * @param list<int> $modifiers
     */
    private static function visibility(array $modifiers): Visibility
    {
        return match (true) {
            in_array(T_PRIVATE, $modifiers, true) => Visibility::Private,
            in_array(T_PROTECTED, $modifiers, true) => Visibility::Protected,
            default => Visibility::Public,
        };
    }
}
