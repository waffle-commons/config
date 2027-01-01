<?php

declare(strict_types=1);

namespace Waffle\Commons\Config\Trait;

/**
 * @deprecated since 0.1.0-beta8, removed in 1.0.0-RC1: no framework class uses it; parse values in your own code.
 */
#[\Deprecated(message: 'no framework class uses it; parse values in your own code', since: '0.1.0-beta8')]
trait ParserTrait
{
    public function parseValue(string $value): mixed
    {
        $lowercaseValue = strtolower($value);

        return match (true) {
            // Handle quoted strings first to prevent parsing their content
            str_starts_with($value, '"') && str_ends_with($value, '"'),
            str_starts_with($value, "'") && str_ends_with($value, "'"),
                => substr(string: $value, offset: 1, length: -1),
            // Handle strict booleans and nulls
            $lowercaseValue === 'true' => true,
            $lowercaseValue === 'false' => false,
            $value === '~', $lowercaseValue === 'null', $value === '' => null,
            // Handle numbers
            is_numeric($value) => str_contains($value, '.') ? (float) $value : (int) $value,
            // Default to returning the original string value
            default => $value,
        };
    }
}
