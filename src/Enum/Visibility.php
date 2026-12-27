<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Enum;

/**
 * Member visibility as PHP declares it.
 *
 * Backed by the keyword (E-003): the value is the JSON form of the metadata
 * DPOs (E-001), so `json_encode()` keeps emitting "public", "protected" and
 * "private" — a pure enum could not be encoded at all.
 *
 * Preconditions: Use one of the PHP visibility keywords; unknown backing values are rejected by from.
 *
 * Thread-safety: Enum cases are immutable and shareable.
 *
 * Side effects: None; backed values preserve metadata representation during encoding.
 *
 * References: ADR-008; Specification E-003
 *
 * Example:
 *
 * ```php
 * // illustrative — $metadata comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Enum\Visibility;
 *
 * $metadata->methods['handle']->visibility === Visibility::Public;
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Enum\Visibility;
 * assert(Visibility::from('private') === Visibility::Private);
 * ```
 *
 * @api
 */
enum Visibility: string
{
    case Public = 'public';
    case Protected = 'protected';
    case Private = 'private';
}
