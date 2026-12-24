<?php

declare(strict_types=1);

namespace Componenta\Array\Internal;

use InvalidArgumentException;
use Stringable;

/** @internal */
final class Text
{
    public static function stringify(mixed $value): string
    {
        if ($value === null || is_scalar($value) || $value instanceof Stringable) {
            return (string) $value;
        }

        throw new InvalidArgumentException(sprintf('Cannot convert %s to a string.', get_debug_type($value)));
    }

    /**
     * @param array<array-key, mixed> $items
     * @param list<string> $pairs
     */
    public static function appendQuery(array $items, ?string $prefix, array &$pairs): void
    {
        foreach ($items as $key => $value) {
            $segment = rawurlencode((string) $key);
            $name = $prefix === null ? $segment : $prefix . '[' . $segment . ']';
            if (is_array($value)) {
                self::appendQuery($value, $name, $pairs);
            } else {
                $pairs[] = $name . '=' . rawurlencode(self::stringify($value));
            }
        }
    }
}
