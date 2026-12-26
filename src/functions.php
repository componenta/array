<?php

declare(strict_types=1);

namespace Componenta\Array;

use ArrayAccess;
use Componenta\Array\Internal\Dot;
use Componenta\Array\Internal\Text;
use Componenta\Arrayable\Arrayable;
use Componenta\Types\TypeMode;
use Componenta\Types\ValueType;
use InvalidArgumentException;
use ReflectionReference;
use TypeError;

/**
 * Checks if a key exists in an array or ArrayAccess object
 *
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<contravariant TKey, *> $target
 * @param TKey $key Key to check
 * @return bool True if key exists
 */
function array_has(array|ArrayAccess $target, int|string $key): bool
{
    if (is_array($target)) {
        return array_key_exists($key, $target);
    }

    return $target->offsetExists($key);
}

/**
 * Checks if at least one of the specified keys exists
 *
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<TKey, *> $target
 * @param array<TKey> $keys Keys to check
 * @return bool
 */
function array_has_any(array|ArrayAccess $target, array $keys): bool
{
    return array_any($keys, static fn($key) => array_has($target, $key));

}

/**
 * Checks if all specified keys exist
 *
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<TKey, *> $target
 * @param array<TKey> $keys Keys to check
 * @return bool
 */
function array_has_all(array|ArrayAccess $target, array $keys): bool
{
    return array_all($keys, static fn($key) => array_has($target, $key));

}

/**
 * Checks if a key is missing
 *
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<TKey, *> $target
 * @param TKey $key Key to check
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
 * Gets a value matching a runtime category or a class or interface name.
 *
 * @template T of object
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<TKey, *> $target
 * @param TKey $key Key to get value from
 * @param ValueType|class-string<T> $expectedType
 * @return ($expectedType is ValueType ? mixed : T)
 * @throws InvalidArgumentException If key does not exist
 * @throws TypeError If value type does not match expected type
 */
function array_get_typed(
    array|ArrayAccess $target,
    int|string $key,
    ValueType|string $expectedType,
): mixed {
    if (!array_has($target, $key)) {
        throw new InvalidArgumentException(
            sprintf('Key "%s" does not exist', $key)
        );
    }

    $value = $target[$key];
    if ($expectedType instanceof ValueType) {
        $mode = $expectedType === ValueType::Callable ? TypeMode::CallableFirst : TypeMode::Native;
        if (ValueType::of($value, $mode) === $expectedType) {
            return $value;
        }
        $expectedType = $expectedType->value;
    } elseif ($value instanceof $expectedType) {
        return $value;
    }

    throw new TypeError(sprintf(
        'Expected type "%s" for key "%s", got "%s"',
        $expectedType,
        $key,
        get_debug_type($value),
    ));
}

/**
 * Gets a value from array/ArrayAccess with default value
 *
 * @template T
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<TKey, *> $target
 * @param TKey $key Key to get value from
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

/**
 * Return the updated array or update the supplied ArrayAccess object.
 *
 * @template TKey of array-key
 * @template TValue
 * @param array<array-key, mixed>|ArrayAccess<TKey, TValue> $target
 * @param TKey $key
 * @param TValue $value
 * @return array<array-key, mixed>|ArrayAccess<TKey, TValue>
 */
function array_set(array|ArrayAccess $target, int|string $key, mixed $value): array|ArrayAccess
{
    if (is_array($target)) {
        return array_replace($target, [$key => $value]);
    }

    $target->offsetSet($key, $value);

    return $target;
}

/**
 * Gets a value or throws an exception if key does not exist
 *
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<TKey, *> $target
 * @param TKey $key Key to get value from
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
 * @param array<array-key, mixed>|ArrayAccess<contravariant string, *> $target
 * @param string $path Path in dot notation
 * @param T $default Default value
 * @return mixed|T
 */
function array_path(array|ArrayAccess $target, string $path, mixed $default = null): mixed
{
    $segments = Dot::segments($path);
    if ((count($segments) !== 1 || $segments[0] !== $path) && array_has($target, $path)) {
        return $target[$path];
    }

    $current = $target;
    foreach ($segments as $segment) {
        if ((!is_array($current) && !$current instanceof ArrayAccess) || !array_has($current, $segment)) {
            return $default;
        }

        $current = $current[$segment];
    }

    return $current;
}

/**
 * Gets a value using dot notation or throws an exception
 *
 * @param array<array-key, mixed>|ArrayAccess<contravariant string, *> $target
 * @param string $path Path in dot notation
 * @param string|null $message Custom error message
 * @return mixed
 * @throws InvalidArgumentException If path is not found
 */
function array_path_or_fail(array|ArrayAccess $target, string $path, ?string $message = null): mixed
{
    $missing = new \stdClass();
    $value = array_path($target, $path, $missing);
    if ($value === $missing) {
        throw new InvalidArgumentException(
            $message ?? sprintf('Required path "%s" does not exist', $path)
        );
    }

    return $value;
}

/**
 * Gets only specified keys from array
 *
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<TKey, *> $target
 * @param array<TKey> $keys Keys to pick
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
 * @template TKey of array-key
 * @template TValue
 * @param array<array-key, mixed>|ArrayAccess<TKey, TValue> $target
 * @param TKey $key
 * @param TValue $value
 * @return void
 */
function array_put(array|ArrayAccess &$target, int|string $key, mixed $value): void
{
    if (is_array($target)) {
        $target[$key] = $value;
    } else {
        $target->offsetSet($key, $value);
    }
}

/**
 * Adds a value only if the key does not exist
 *
 * @template TKey of array-key
 * @template TValue
 * @param array<array-key, mixed>|ArrayAccess<TKey, TValue> $target
 * @param TKey $key
 * @param TValue $value
 * @return array<array-key, mixed>|ArrayAccess<TKey, TValue>
 */
function array_add(array|ArrayAccess &$target, int|string $key, mixed $value): array|ArrayAccess
{
    if (!array_has($target, $key)) {
        array_put($target, $key, $value);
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
    Dot::change($target, $path, $value, remove: false);
}

/**
 * Removes a key from array or ArrayAccess
 *
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<TKey, *> $target
 * @param TKey $key Key to remove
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
    Dot::change($target, $path, null, remove: true);
}

/**
 * Gets and removes a value from array
 *
 * @template T
 * @template TKey of array-key
 * @param array<array-key, mixed>|ArrayAccess<TKey, *> $target
 * @param TKey $key Key
 * @param T $default Default value
 * @return mixed|T
 */
function array_pull(array|ArrayAccess &$target, int|string $key, mixed $default = null): mixed
{
    if (!array_has($target, $key)) {
        return $default;
    }

    $value = $target[$key];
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
            continue;
        }

        $values = $depth === 1 ? $item : array_flatten($item, $depth > 0 ? $depth - 1 : 0);
        foreach ($values as $value) {
            $result[] = $value;
        }
    }

    return $result;
}

/**
 * Merges array entries and skips values that are not arrays.
 *
 * @param array<array-key, mixed> $array
 * @return array<array-key, mixed>
 */
function array_collapse(array $array): array
{
    $parts = [];
    foreach ($array as $values) {
        if (is_array($values)) {
            $parts[] = $values;
        }
    }

    return array_merge(...$parts);
}

/**
 * Converts multi-dimensional array to flat array with dot keys
 *
 * @param array<array-key, mixed> $array Array
 * @param string $prepend Encoded path prefix
 * @return array<array-key, mixed>
 */
function array_dot(array $array, string $prepend = ''): array
{
    $result = [];

    Dot::flatten($array, $prepend === '' ? null : $prepend, $result);

    return $result;
}

/**
 * Converts array with dot keys to multi-dimensional array
 *
 * @param array<array-key, mixed> $array Array with dot keys
 * @throws InvalidArgumentException If a decoded path collides with another entry
 * @return array<array-key, mixed>
 */
function array_undot(array $array): array
{
    $result = [];

    // A leaf may itself be an array. Only branches created here can have children.
    $branches = [];
    foreach ($array as $key => $value) {
        $segments = Dot::segments((string) $key);
        $last = array_pop($segments);
        $current = &$result;
        $prefix = null;

        foreach ($segments as $segment) {
            $prefix = $prefix === null ? Dot::escape($segment) : $prefix . '.' . Dot::escape($segment);
            if (!array_key_exists($segment, $current)) {
                $branches[$prefix] = true;
                $current[$segment] = [];
            } elseif (!isset($branches[$prefix]) || !is_array($current[$segment])) {
                throw new InvalidArgumentException(sprintf('Path "%s" is also a value.', $prefix));
            }
            $current = &$current[$segment];
        }

        if (array_key_exists($last, $current)) {
            throw new InvalidArgumentException(sprintf('Conflicting path "%s".', $key));
        }
        $current[$last] = $value;
        unset($current);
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
 * @param string|int|null $key Index field. Missing or null indexes are skipped.
 * @throws InvalidArgumentException If a non-null index is not an integer or string
 * @throws \Error If a declared object property cannot be read
 * @return array<array-key, mixed>
 */
function array_pluck(array $array, string|int $value, string|int|null $key = null): array
{
    $read = static function (mixed $item, string|int $field): mixed {
        if (is_array($item) || $item instanceof ArrayAccess) {
            return $item[$field] ?? null;
        }

        $name = (string) $field;
        if (!is_object($item) || !property_exists($item, $name)) {
            return null;
        }
        if ($item::class !== \stdClass::class && (new \ReflectionProperty($item, $name))->isStatic()) {
            throw new \Error(sprintf('Cannot read static property %s::$%s as an instance field.', $item::class, $name));
        }

        return $item->$name;
    };

    $result = [];
    foreach ($array as $item) {
        $itemValue = $read($item, $value);
        if ($key === null) {
            $result[] = $itemValue;
            continue;
        }

        $itemKey = $read($item, $key);
        if ($itemKey === null) {
            continue;
        }
        if (!is_int($itemKey) && !is_string($itemKey)) {
            throw new InvalidArgumentException(sprintf(
                'Expected a string or integer index in field "%s", got %s.',
                $key,
                get_debug_type($itemKey),
            ));
        }
        $result[$itemKey] = $itemValue;
    }

    return $result;
}

/**
 * Wraps value in array if it's not an array
 *
 * @template T
 * @param T $value Value
 * @return ($value is array ? T&array<array-key, mixed> : array{T})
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
 * @throws InvalidArgumentException If the input is empty or the count is less than one
 */
function array_random(array $array, int $count = 1): mixed
{
    if ($count < 1) {
        throw new InvalidArgumentException('Count must be at least 1');
    }

    if ($array === []) {
        throw new InvalidArgumentException('Cannot select a random element from an empty array');
    }

    if ($count === 1) {
        return $array[array_rand($array)];
    }

    $keys = array_rand($array, min($count, count($array)));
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
 * @template TRow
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

    // The key sets are identical. Replacement keeps the sorted order and replaces every priority with its row.
    /** @var array<TKey, TRow> $sorted */
    $sorted = array_replace($values, $rows);

    return $sorted;
}

/**
 * Sorts dense integer ranges by value and all other arrays by key, recursively.
 *
 * @throws InvalidArgumentException If the values cannot be compared using the requested flags
 *
 * @param array<array-key, mixed> $array Array
 * @param int $flags Sort flags
 * @param bool $descending Sort descending
 * @return array<array-key, mixed>
 */
function array_sort_recursive(array $array, int $flags = SORT_REGULAR, bool $descending = false): array
{
    $sorted = [];
    $size = count($array);
    $dense = true;
    foreach ($array as $key => $value) {
        $dense = $dense && is_int($key) && $key >= 0 && $key < $size;
        $sorted[$key] = is_array($value) ? array_sort_recursive($value, $flags, $descending) : $value;
    }

    if ($dense) {
        if ($flags === SORT_REGULAR) {
            if (array_any($sorted, static fn($v) => is_object($v))
                && array_any($sorted, static fn($v) => is_int($v) || is_float($v))) {
                throw new InvalidArgumentException('Cannot compare objects and numbers in the same list.');
            }
        } else {
            foreach ($sorted as $item) {
                if ($item === null || is_scalar($item) || ($flags !== SORT_NUMERIC && $item instanceof \Stringable)) {
                    continue;
                }

                throw new InvalidArgumentException(sprintf('Cannot compare %s with sort flags %d.', get_debug_type($item), $flags));
            }
        }
        array_multisort($sorted, $descending ? SORT_DESC : SORT_ASC, $flags);
    } elseif ($descending) {
        krsort($sorted, $flags);
    } else {
        ksort($sorted, $flags);
    }

    return $sorted;
}

/**
 * Joins array elements with separators
 *
 * @param array<array-key, mixed> $array Array
 * @param string $glue Separator
 * @param string $lastGlue Last element separator
 * @throws InvalidArgumentException If a value cannot be converted to a string
 * @return string
 */
function array_join(array $array, string $glue = ', ', string $lastGlue = ''): string
{
    $parts = array_map(Text::stringify(...), $array);
    if ($lastGlue === '' || count($parts) < 2) {
        return implode($glue, $parts);
    }

    $last = array_pop($parts);

    return implode($glue, $parts) . $lastGlue . $last;
}

/**
 * Groups entries by callback result, preserving input keys and order within each group.
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param callable(T, array-key): array-key $callback Grouping function
 * @return array<array-key, array<array-key, T>>
 */
function array_chunk_by(array $array, callable $callback): array
{
    $result = [];
    foreach ($array as $key => $value) {
        $result[$callback($value, $key)][$key] = $value;
    }

    return $result;
}

/**
 * Takes the first N elements, or the last N when the limit is negative.
 *
 * @template T
 * @param array<array-key, T> $array Array
 * @param int $limit Number of elements
 * @return array<array-key, T>
 */
function array_take(array $array, int $limit): array
{
    return $limit < 0
        ? array_slice($array, $limit, null, true)
        : array_slice($array, 0, $limit, true);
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
    // Separate sets keep numeric strings distinct from integers without modifying the strings.
    $integers = [];
    $strings = [];
    $other = [];
    $result = [];

    foreach ($array as $key => $value) {
        $id = $callback($value, $key);
        if (is_int($id)) {
            if (isset($integers[$id])) {
                continue;
            }
            $integers[$id] = true;
        } elseif (is_string($id)) {
            if (isset($strings[$id])) {
                continue;
            }
            $strings[$id] = true;
        } else {
            if (in_array($id, $other, true)) {
                continue;
            }
            $other[] = $id;
        }

        $result[$key] = $value;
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
        $referenceReplacements = [];
        foreach ($array as $key => $value) {
            if (is_int($key)) {
                $result[] = $value;
                continue;
            }
            if (is_array($value) && isset($result[$key]) && is_array($result[$key])) {
                $value = array_merge_recursive_distinct($result[$key], $value);
            }
            if (array_key_exists($key, $result) && ReflectionReference::fromArrayElement($result, $key) !== null) {
                $referenceReplacements[$key] = $value;
            } else {
                $result[$key] = $value;
            }
        }
        if ($referenceReplacements !== []) {
            $result = array_replace($result, $referenceReplacements);
        }
    }

    return $result;
}

/**
 * Builds query string from array
 *
 * @param array<array-key, mixed> $array Array
 * @param string $prefix Unencoded top-level key
 * @throws InvalidArgumentException If a value cannot be converted to a string
 * @return string
 */
function array_query(array $array, string $prefix = ''): string
{
    $pairs = [];
    Text::appendQuery($array, $prefix === '' ? null : rawurlencode($prefix), $pairs);

    return implode('&', $pairs);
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

/**
 * Uses the Arrayable representation before considering iteration.
 *
 * @return array<array-key, mixed>
 */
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
