<?php

declare(strict_types=1);

/*
 * The workload of the lane attribute-scan/opcache: the corpus of
 * devkit-instructions.php scanned for an attribute that one class in 1,001
 * has. What it counts is how cheaply a file that cannot match is refused
 * (ADR-013).
 */

const LANE_ATTRIBUTE = 'Lane\\Support\\Rare';

require __DIR__ . '/devkit-instructions.php';
