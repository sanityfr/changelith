<?php

namespace App\Services\Changelith;

use RuntimeException;

/**
 * Thrown when a CSV file cannot be read or understood well enough to compare.
 */
final class CsvParseException extends RuntimeException {}
