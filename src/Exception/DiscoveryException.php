<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\Contract\Exception\ExceptionInterface;

/**
 * Root of every failure raised by class discovery.
 *
 * Each concrete exception names the family of kariricode/contract that
 * says who can fix it (Specification 4.8.1 §8.4, E-075, E-076), so an edge
 * maps it to an answer without knowing this package; the numeric code keeps
 * failures countable without parsing messages (ARFA 1.3 P5). A scan path,
 * the limits, the tree it walks, the classes it reads and the options of
 * the bridge belong to the application, so their failures are
 * Configuration; four of them keep their 3.0 family as a second one until
 * 4.0.0, which `Category::of()` reads after Configuration (ADR-011).
 *
 * Codes — kariricode/class-discovery owns 8700–8799:
 *
 * | Code | Exception                          | Family (and the one kept until 4.0.0) |
 * |------|------------------------------------|---------------------------------------|
 * | 8701 | PathNotFoundException              | Configuration (NotFound)              |
 * | 8702 | SymlinkEscapeException             | Configuration (Runtime)               |
 * | 8710 | ScanLimitExceededException (depth) | Configuration (Runtime)               |
 * | 8711 | ScanLimitExceededException (files) | Configuration (Runtime)               |
 * | 8720 | CacheIntegrityException            | Runtime                               |
 * | 8721 | InsecureCacheDirectoryException    | Configuration                         |
 * | 8722 | InsecureCacheDirectoryException    | Configuration                         |
 * | 8730 | CircularDependencyException        | Configuration (Runtime)               |
 * | 8740 | InvalidConfigurationException      | Configuration                         |
 *
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Exception\DiscoveryException;
 *
 * try {
 *     $scanner->scan(['src/']);
 * } catch (DiscoveryException $e) {
 *     $e->getCode(); // 8701 when 'src/' does not exist
 * }
 * ```
 *
 * @see docs/spec/SPEC-001-component-specification.md §6
 *
 * @api
 */
abstract class DiscoveryException extends \RuntimeException implements ExceptionInterface {}
