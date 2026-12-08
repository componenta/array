<?php

declare(strict_types=1);

namespace Componenta\Array;

use ArrayAccess;
use Componenta\Arrayable\Arrayable;
use InvalidArgumentException;
use TypeError;

/**
 * Checks if a key exists in an array or ArrayAccess object
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param int|string $key Key to check
 * @return bool True if key exists
 */
function array_has(array|ArrayAccess $target, int|string $key): bool
{
    if (isset($target[$key])) {
        return true;
    }

    if (is_array($target)) {
        return array_key_exists($key, $target);
    }

    return $target->offsetExists($key);
}

/**
 * Checks if at least one of the specified keys exists
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param array<int|string> $keys Keys to check
 * @return bool
 */
function array_has_any(array|ArrayAccess $target, array $keys): bool
{
    return array_any($keys, static fn($key) => array_has($target, $key));

}

/**
 * Checks if all specified keys exist
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param array<int|string> $keys Keys to check
 * @return bool
 */
function array_has_all(array|ArrayAccess $target, array $keys): bool
{
    return array_all($keys, static fn($key) => array_has($target, $key));

}

/**
 * Checks if a key is missing
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param int|string $key Key to check
 * @return bool
 */
function array_missing(array|ArrayAccess $target, int|string $key): bool
{
    return !array_has($target, $key);
}

/**
 * Checks if an array contains a value.
 *
 * @param array<array-key, mixed> $target
 */
function array_contains(array $target, mixed $value, bool $strict = true): bool
{
    return in_array($value, $target, $strict);
}

/**
 * Gets a value from array/ArrayAccess with type guarantee
 *
 * @template T
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param int|string $key Key to get value from
 * @param class-string<T>|'string'|'int'|'float'|'bool'|'array'|'object'|'null' $expectedType Expected type
 * @return T|string|int|float|bool|array<array-key, mixed>|object|null
 * @throws InvalidArgumentException If key does not exist
 * @throws TypeError If value type does not match expected type
 */
function array_get_typed(
    array|ArrayAccess $target,
    int|string $key,
    string $expectedType
): mixed {
    if (!array_has($target, $key)) {
        throw new InvalidArgumentException(
            sprintf('Key "%s" does not exist', $key)
        );
    }

    $value = $target[$key];
    $actualType = get_debug_type($value);

    $isValid = match ($expectedType) {
        'string' => is_string($value),
        'int' => is_int($value),
        'float' => is_float($value),
        'bool' => is_bool($value),
        'array' => is_array($value),
        'object' => is_object($value),
        'null' => is_null($value),
        default => $value instanceof $expectedType,
    };

    if (!$isValid) {
        throw new TypeError(
            sprintf(
                'Expected type "%s" for key "%s", got "%s"',
                $expectedType,
                $key,
                $actualType
            )
        );
    }

    return $value;
}

/**
 * Gets a value from array/ArrayAccess with default value
 *
 * @template T
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param int|string $key Key to get value from
 * @param T $default Default value
 * @return mixed|T
 */
function array_get(array|ArrayAccess $target, int|string $key, mixed $default = null): mixed
{
    if (!array_has($target, $key)) {
        return $default;
    }

    return $target[$key];
}

function array_set(array|ArrayAccess $target, mixed $key, mixed $value): array|ArrayAccess
{
    $target[$key] = $value;
    return $target;
}

/**
 * Gets a value or throws an exception if key does not exist
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param int|string $key Key to get value from
 * @param string|null $message Custom error message
 * @return mixed
 * @throws InvalidArgumentException If key does not exist
 */
function array_get_or_fail(array|ArrayAccess $target, int|string $key, ?string $message = null): mixed
{
    if (!array_has($target, $key)) {
        throw new InvalidArgumentException(
            $message ?? sprintf('Required key "%s" does not exist', $key)
        );
    }

    return $target[$key];
}

/**
 * Gets a value using dot notation (a.b.c)
 *
 * @template T
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param string $path Path in dot notation
 * @param T $default Default value
 * @return mixed|T
 */
function array_path(array|ArrayAccess $target, string $path, mixed $default = null): mixed
{
    if (array_has($target, $path)) {
        return $target[$path];
    }

    $segments = explode('.', $path);
    $current = $target;

    foreach ($segments as $segment) {
        if (!is_accessible($current) || !array_has($current, $segment)) {
            return $default;
        }

        $current = $current[$segment];
    }

    return $current;
}

/**
 * Gets a value using dot notation or throws an exception
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param string $path Path in dot notation
 * @param string|null $message Custom error message
 * @return mixed
 * @throws InvalidArgumentException If path is not found
 */
function array_path_or_fail(array|ArrayAccess $target, string $path, ?string $message = null): mixed
{
    if (array_has($target, $path)) {
        return $target[$path];
    }

    $segments = explode('.', $path);
    $current = $target;

    foreach ($segments as $segment) {
        if (!is_accessible($current) || !array_has($current, $segment)) {
            throw new InvalidArgumentException(
                $message ?? sprintf('Required path "%s" does not exist', $path)
            );
        }

        $current = $current[$segment];
    }

    return $current;
}

/**
 * Gets only specified keys from array
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param array<int|string> $keys Keys to pick
 * @return array<array-key, mixed>
 */
function array_only(array|ArrayAccess $target, array $keys): array
{
    $result = [];

    foreach ($keys as $key) {
        if (array_has($target, $key)) {
            $result[$key] = $target[$key];
        }
    }

    return $result;
}

/**
 * Gets all keys except specified ones
 *
 * @param array<array-key, mixed> $target Array
 * @param array<int|string> $keys Keys to exclude
 * @return array<array-key, mixed>
 */
function array_except(array $target, array $keys): array
{
    $result = $target;

    foreach ($keys as $key) {
        unset($result[$key]);
    }

    return $result;
}

/**
 * Sets a value in array or ArrayAccess by reference
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param int|string $key Key
 * @param mixed $value Value
 * @return void
 */
function array_put(array|ArrayAccess &$target, int|string $key, mixed $value): void
{
    $target[$key] = $value;
}

/**
 * Adds a value only if the key does not exist
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param int|string $key Key
 * @param mixed $value Value
 * @return array|ArrayAccess
 */
function array_add(array|ArrayAccess &$target, int|string $key, mixed $value): array|ArrayAccess
{
    if (!array_has($target, $key)) {
        $target[$key] = $value;
    }

    return $target;
}

/**
 * Sets a value using dot notation
 *
 * @param array<array-key, mixed> $target Array (by reference)
 * @param string $path Path in dot notation
 * @param mixed $value Value
 * @return void
 */
function array_set_path(array &$target, string $path, mixed $value): void
{
    $segments = explode('.', $path);
    $current = &$target;

    foreach ($segments as $i => $segment) {
        if ($i === count($segments) - 1) {
            $current[$segment] = $value;
            return;
        }

        if (!isset($current[$segment]) || !is_array($current[$segment])) {
            $current[$segment] = [];
        }

        $current = &$current[$segment];
    }
}

/**
 * Removes a key from array or ArrayAccess
 *
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param int|string $key Key to remove
 * @return void
 */
function array_forget(array|ArrayAccess &$target, int|string $key): void
{
    if (is_array($target)) {
        unset($target[$key]);
    } else {
        $target->offsetUnset($key);
    }
}

/**
 * Removes a value using dot notation
 *
 * @param array<array-key, mixed> $target Array (by reference)
 * @param string $path Path in dot notation
 * @return void
 */
function array_forget_path(array &$target, string $path): void
{
    $segments = explode('.', $path);
    $current = &$target;

    foreach ($segments as $i => $segment) {
        if ($i === count($segments) - 1) {
            unset($current[$segment]);
            return;
        }

        if (!isset($current[$segment]) || !is_array($current[$segment])) {
            return;
        }

        $current = &$current[$segment];
    }
}

/**
 * Gets and removes a value from array
 *
 * @template T
 * @param array<array-key, mixed>|ArrayAccess $target Array or ArrayAccess object
 * @param int|string $key Key
 * @param T $default Default value
 * @return mixed|T
 */
function array_pull(array|ArrayAccess &$target, int|string $key, mixed $default = null): mixed
{
    $value = array_get($target, $key, $default);
    array_forget($target, $key);

    return $value;
}

/**
 * Prepends an element to the beginning of an array
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param T $value Value
 * @param int|string|null $key Key (if null, numeric index is used)
 * @return array<array-key, T>
 */
function array_prepend(array $array, mixed $value, int|string|null $key = null): array
{
    if ($key === null) {
        array_unshift($array, $value);
    } else {
        $array = [$key => $value] + $array;
    }

    return $array;
}

/**
 * Flattens a multi-dimensional array
 *
 * @param array<array-key, mixed> $array Array
 * @param int $depth Maximum depth (0 = infinite)
 * @return array<int, mixed>
 */
function array_flatten(array $array, int $depth = 0): array
{
    $result = [];

    foreach ($array as $item) {
        if (!is_array($item)) {
            $result[] = $item;
        } elseif ($depth === 1) {
            $result = array_merge($result, array_values($item));
        } else {
            $result = array_merge($result, array_flatten($item, $depth > 0 ? $depth - 1 : 0));
        }
    }

    return $result;
}

/**
 * Collapses an array of arrays into a single array
 *
 * @param array<array-key, array<array-key, mixed>> $array Array of arrays
 * @return array<array-key, mixed>
 */
function array_collapse(array $array): array
{
    $result = [];

    foreach ($array as $values) {
        if (!is_array($values)) {
            continue;
        }

        $result = array_merge($result, $values);
    }

    return $result;
}

/**
 * Converts multi-dimensional array to flat array with dot keys
 *
 * @param array<array-key, mixed> $array Array
 * @param string $prepend Key prefix
 * @return array<string, mixed>
 */
function array_dot(array $array, string $prepend = ''): array
{
    $result = [];

    foreach ($array as $key => $value) {
        $newKey = $prepend !== '' ? $prepend . '.' . $key : (string) $key;

        if (is_array($value) && !empty($value)) {
            $result = array_merge($result, array_dot($value, $newKey));
        } else {
            $result[$newKey] = $value;
        }
    }

    return $result;
}

/**
 * Converts array with dot keys to multi-dimensional array
 *
 * @param array<string, mixed> $array Array with dot keys
 * @return array<array-key, mixed>
 */
function array_undot(array $array): array
{
    $result = [];

    foreach ($array as $key => $value) {
        array_set_path($result, $key, $value);
    }

    return $result;
}

/**
 * Divides array into two: array of keys and array of values
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @return array{0: array<int, array-key>, 1: array<int, T>}
 */
function array_divide(array $array): array
{
    return [array_keys($array), array_values($array)];
}

/**
 * Filters array through callback
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): bool $callback Filter function
 * @return array<array-key, T>
 */
function array_where(array $array, callable $callback): array
{
    return array_filter($array, $callback, ARRAY_FILTER_USE_BOTH);
}

/**
 * Finds first element matching condition
 *
 * @template T
 * @template D
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): bool|null $callback Check function
 * @param D $default Default value
 * @return T|D
 */
function array_first(array $array, ?callable $callback = null, mixed $default = null): mixed
{
    if ($callback === null) {
        if (empty($array)) {
            return $default;
        }

        return reset($array);
    }

    foreach ($array as $key => $value) {
        if ($callback($value, $key)) {
            return $value;
        }
    }

    return $default;
}

/**
 * Finds the key of the first element matching condition.
 *
 * @template T
 * @param array<array-key, T> $array
 * @param callable(T, array-key): bool $callback
 */
function array_find_key(array $array, callable $callback): int|string|null
{
    foreach ($array as $key => $value) {
        if ($callback($value, $key)) {
            return $key;
        }
    }

    return null;
}

/**
 * Finds last element matching condition
 *
 * @template T
 * @template D
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): bool|null $callback Check function
 * @param D $default Default value
 * @return T|D
 */
function array_last(array $array, ?callable $callback = null, mixed $default = null): mixed
{
    if ($callback === null) {
        if (empty($array)) {
            return $default;
        }

        return end($array);
    }

    return array_first(array_reverse($array, true), $callback, $default);
}

/**
 * Extracts values by key from array of arrays/objects
 *
 * @param array<array-key, mixed> $array Array of arrays or objects
 * @param string|int $value Key to extract values
 * @param string|int|null $key Key for indexing result
 * @return array<array-key, mixed>
 */
function array_pluck(array $array, string|int $value, string|int|null $key = null): array
{
    $result = [];

    foreach ($array as $item) {
        $itemValue = match (true) {
            is_array($item), $item instanceof ArrayAccess => $item[$value] ?? null,
            is_object($item) && property_exists($item, $value) => $item->$value,
            default => null,
        };

        if ($key === null) {
            $result[] = $itemValue;
        } else {
            $itemKey = match (true) {
                is_array($item), $item instanceof ArrayAccess => $item[$key] ?? null,
                is_object($item) && property_exists($item, $key) => $item->$key,
                default => null,
            };

            if ($itemKey !== null) {
                $result[$itemKey] = $itemValue;
            }
        }
    }

    return $result;
}

/**
 * Wraps value in array if it's not an array
 *
 * @template T
 * @param T $value Value
 * @return ($value is array ? T : array{T})
 */
function array_wrap(mixed $value): array
{
    if (is_array($value)) {
        return $value;
    }

    return [$value];
}

/**
 * Checks if value is array or ArrayAccess
 *
 * @param mixed $value Value to check
 * @return bool
 */
function is_accessible(mixed $value): bool
{
    return is_array($value) || $value instanceof ArrayAccess;
}

/**
 * Checks that array exists and is not empty
 *
 * @param mixed $value Value to check
 * @return bool
 */
function array_exists(mixed $value): bool
{
    return is_array($value) && !empty($value);
}

/**
 * Checks if array is associative
 *
 * @param array<array-key, mixed> $array Array
 * @return bool
 */
function array_is_assoc(array $array): bool
{
    return !array_is_list($array);
}

/**
 * Groups array elements by callback result
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): array-key $callback Grouping function
 * @return array<array-key, array<array-key, T>>
 */
function array_group_by(array $array, callable $callback): array
{
    $result = [];

    foreach ($array as $key => $value) {
        $groupKey = $callback($value, $key);
        $result[$groupKey][] = $value;
    }

    return $result;
}

/**
 * Creates associative array using callback for keys
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): array-key $callback Function to generate keys
 * @return array<array-key, T>
 */
function array_key_by(array $array, callable $callback): array
{
    $result = [];

    foreach ($array as $key => $value) {
        $newKey = $callback($value, $key);
        $result[$newKey] = $value;
    }

    return $result;
}

/**
 * Applies callback to each element preserving keys
 *
 * @template T
 * @template R
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): R $callback Transformation function
 * @return array<array-key, R>
 */
function array_map_with_keys(array $array, callable $callback): array
{
    $result = [];

    foreach ($array as $key => $value) {
        $result[$key] = $callback($value, $key);
    }

    return $result;
}

/**
 * Checks that all elements satisfy condition
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): bool $callback Check function
 * @return bool
 */
function array_every(array $array, callable $callback): bool
{
    return array_all($array, static fn($value, $key) => $callback($value, $key));

}

/**
 * Checks that at least one element satisfies condition
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): bool $callback Check function
 * @return bool
 */
function array_some(array $array, callable $callback): bool
{
    return array_any($array, static fn($value, $key) => $callback($value, $key));

}

/**
 * Partitions array by condition
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): bool $callback Partition function
 * @return array{0: array<array-key, T>, 1: array<array-key, T>}
 */
function array_partition(array $array, callable $callback): array
{
    $passed = [];
    $failed = [];

    foreach ($array as $key => $value) {
        if ($callback($value, $key)) {
            $passed[$key] = $value;
        } else {
            $failed[$key] = $value;
        }
    }

    return [$passed, $failed];
}

/**
 * Gets random element(s) from array
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param int $count Number of elements (1 by default)
 * @return T|array<array-key, T>
 * @throws InvalidArgumentException
 */
function array_random(array $array, int $count = 1): mixed
{
    if ($count < 1) {
        throw new InvalidArgumentException('Count must be at least 1');
    }

    $keys = array_rand($array, min($count, count($array)));

    if ($count === 1) {
        return $array[$keys];
    }

    $result = [];
    foreach ((array) $keys as $key) {
        $result[$key] = $array[$key];
    }

    return $result;
}

/**
 * Shuffles array preserving keys
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @return array<array-key, T>
 */
function array_shuffle(array $array): array
{
    $keys = array_keys($array);
    shuffle($keys);

    $result = [];
    foreach ($keys as $key) {
        $result[$key] = $array[$key];
    }

    return $result;
}

/**
 * Sorts array through callback preserving keys
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, T): int $callback Comparison function
 * @param bool $descending Sort descending
 * @return array<array-key, T>
 */
function array_sort(array $array, callable $callback, bool $descending = false): array
{
    $descending ? uasort($array, fn($a, $b) => $callback($b, $a))
        : uasort($array, $callback);

    return $array;
}

/**
 * Sorts rows by an integer field, preserving their keys and input order for ties.
 *
 * @template TKey of array-key
 * @template TRow of array
 * @param array<TKey, TRow> $rows
 * @param int|string $field Key of the integer in each row
 * @param bool $descending Sort highest values first
 * @return array<TKey, TRow>
 * @throws InvalidArgumentException If a row lacks the field or its value is not an integer
 */
function array_sort_by_int_field(
    array $rows,
    int|string $field = 'priority',
    bool $descending = true,
): array {
    $values = [];
    foreach ($rows as $key => $row) {
        $value = is_array($row) ? ($row[$field] ?? null) : null;
        if (!is_int($value)) {
            throw new InvalidArgumentException(sprintf('Expected integer field "%s" at row "%s".', $field, $key));
        }

        $values[$key] = $value;
    }

    if ($descending) {
        arsort($values, SORT_REGULAR);
    } else {
        asort($values, SORT_REGULAR);
    }

    // Restore the original rows in the order of the sorted keys.
    return array_replace($values, $rows);
}

/**
 * Recursively sorts array
 *
 * @param array<array-key, mixed> $array Array
 * @param int $flags Sort flags
 * @param bool $descending Sort descending
 * @return array<array-key, mixed>
 */
function array_sort_recursive(array $array, int $flags = SORT_REGULAR, bool $descending = false): array
{
    foreach ($array as &$value) {
        if (is_array($value)) {
            $value = array_sort_recursive($value, $flags, $descending);
        }
    }

    if (array_is_list($array)) {
        $descending ? rsort($array, $flags) : sort($array, $flags);
    } else {
        $descending ? krsort($array, $flags) : ksort($array, $flags);
    }

    return $array;
}

/**
 * Joins array elements with separators
 *
 * @param array<array-key, mixed> $array Array
 * @param string $glue Separator
 * @param string $lastGlue Last element separator
 * @return string
 */
function array_join(array $array, string $glue = ', ', string $lastGlue = ''): string
{
    if (empty($array)) {
        return '';
    }

    if (count($array) === 1) {
        return (string) reset($array);
    }

    if ($lastGlue === '') {
        return implode($glue, $array);
    }

    $last = array_pop($array);

    return implode($glue, $array) . $lastGlue . $last;
}

/**
 * Chunks array by callback condition
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): array-key $callback Grouping function
 * @return array<array-key, array<array-key, T>>
 */
function array_chunk_by(array $array, callable $callback): array
{
    $result = [];
    $currentKey = null;

    foreach ($array as $key => $value) {
        $chunkKey = $callback($value, $key);

        if ($chunkKey !== $currentKey) {
            $currentKey = $chunkKey;
            $result[$currentKey] = [];
        }

        $result[$currentKey][$key] = $value;
    }

    return $result;
}

/**
 * Takes first N elements from array
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param int $limit Number of elements
 * @return array<array-key, T>
 */
function array_take(array $array, int $limit): array
{
    if ($limit < 0) {
        return array_slice($array, $limit, abs($limit), true);
    }

    return array_slice($array, 0, $limit, true);
}

/**
 * Skips first N elements of array
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param int $count Number of elements to skip
 * @return array<array-key, T>
 */
function array_skip(array $array, int $count): array
{
    return array_slice($array, $count, null, true);
}

/**
 * Removes duplicates by callback result
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): mixed $callback Function to get unique value
 * @return array<array-key, T>
 */
function array_unique_by(array $array, callable $callback): array
{
    $seen = [];
    $result = [];

    foreach ($array as $key => $value) {
        $identifier = $callback($value, $key);

        if (!in_array($identifier, $seen, true)) {
            $seen[] = $identifier;
            $result[$key] = $value;
        }
    }

    return $result;
}

/**
 * Recursively compares associative arrays
 *
 * @param array<array-key, mixed> $array1 First array
 * @param array<array-key, mixed> $array2 Second array
 * @return array<array-key, mixed>
 */
function array_diff_assoc_recursive(array $array1, array $array2): array
{
    $result = [];

    foreach ($array1 as $key => $value) {
        if (!array_key_exists($key, $array2)) {
            $result[$key] = $value;
        } elseif (is_array($value)) {
            if (!is_array($array2[$key])) {
                $result[$key] = $value;
            } else {
                $diff = array_diff_assoc_recursive($value, $array2[$key]);
                if (!empty($diff)) {
                    $result[$key] = $diff;
                }
            }
        } elseif ($value !== $array2[$key]) {
            $result[$key] = $value;
        }
    }

    return $result;
}

/**
 * Recursively merges arrays
 *
 * @param array<array-key, mixed> ...$arrays Arrays to merge
 * @return array<array-key, mixed>
 */
function array_merge_recursive_distinct(array ...$arrays): array
{
    $result = array_shift($arrays) ?? [];

    foreach ($arrays as $array) {
        foreach ($array as $key => $value) {
            if (is_int($key)) {
                $result[] = $value;
            } elseif (is_array($value) && isset($result[$key]) && is_array($result[$key])) {
                $result[$key] = array_merge_recursive_distinct($result[$key], $value);
            } else {
                $result[$key] = $value;
            }
        }
    }

    return $result;
}

/**
 * Builds query string from array
 *
 * @param array<array-key, mixed> $array Array
 * @param string $prefix Key prefix
 * @return string
 */
function array_query(array $array, string $prefix = ''): string
{
    $query = [];

    foreach ($array as $key => $value) {
        if ($prefix === '') {
            $newKey = rawurlencode((string) $key);
        } else {
            $newKey = $prefix . '[' . rawurlencode((string) $key) . ']';
        }

        if (is_array($value)) {
            $query[] = array_query($value, $newKey);
        } else {
            $query[] = $newKey . '=' . rawurlencode((string) $value);
        }
    }

    return implode('&', $query);
}

/**
 * Recursively applies callback to all elements
 *
 * @template T
 * @param array<array-key, mixed> $array Array
 * @param callable(mixed, array-key): T $callback Transformation function
 * @return array<array-key, mixed>
 */
function array_map_recursive(array $array, callable $callback): array
{
    $result = [];

    foreach ($array as $key => $value) {
        $result[$key] = is_array($value)
            ? array_map_recursive($value, $callback)
            : $callback($value, $key);
    }

    return $result;
}

/**
 * Returns array without null values
 *
 * @template T
 * @param array<array-key, T|null> $array Array
 * @return array<array-key, T>
 */
function array_filter_null(array $array): array
{
    return array_filter($array, static fn(mixed $value) => $value !== null);
}

function to_array(mixed $var): array
{
    if ($var instanceof Arrayable) return $var->toArray();
    if ($var instanceof \IteratorAggregate) return \iterator_to_array($var->getIterator());
    if ($var instanceof \Iterator) return \iterator_to_array($var);
    if (is_object($var)) return \get_object_vars($var);
    if (is_array($var)) return $var;
    if ($var === null) return [];

    return [$var];
}
