# Componenta Array

Standalone array helper functions for key checks, nested paths, filtering, mapping, sorting, grouping, recursive transforms, query-string building, and conversion to plain arrays.

Use this package when a library needs predictable array utilities without pulling in a larger collection component.

## Installation

Requires PHP 8.5 or later.

```bash
composer require componenta/array
```

## Related Packages

| Package | Why it matters here |
|---|---|
| `componenta/arrayable` | `to_array()` uses `Componenta\Arrayable\Arrayable` to obtain an object's array representation. |
| `componenta/types` | `array_get_typed()` checks the value category using `Componenta\Types\ValueType`. |
| `componenta/config` | Often works with nested arrays and paths, while configuration access itself stays in `componenta/config`. |

## Usage

```php
use Componenta\Types\ValueType;
use function Componenta\Array\array_get;
use function Componenta\Array\array_get_typed;
use function Componenta\Array\array_path;
use function Componenta\Array\array_set_path;

$data = ['user' => ['name' => 'Ada']];

$name = array_path($data, 'user.name');       // "Ada"
$typedName = array_get_typed($data['user'], 'name', ValueType::String); // "Ada"
$missing = array_get($data, 'email', 'none'); // "none"

array_set_path($data, 'user.email', 'ada@example.com');
```

## Helper Groups

Lookup helpers:

- `array_has` recognises a `null` array value as present. For `ArrayAccess` it calls `offsetExists()` once.
- `array_has_any`
- `array_has_all`
- `array_missing`
- `array_get`
- `array_get_typed` accepts a `ValueType` case or a class or interface name such as `ArrayAccess::class`. It returns the original value without conversion. `ValueType::Callable` checks callability. `ValueType::String`, `Array` and `Object` check the underlying type even for callable values. A missing key throws `InvalidArgumentException`. A type mismatch throws `TypeError`. `ValueType::Resource` accepts open and closed handles. Check `is_resource($value)` before using a handle that must be open.
- `array_get_or_fail`
- `array_path`
- `array_path_or_fail`

Mutation helpers:

- `array_put`
- `array_add`
- `array_set` takes an integer or string key. It returns an updated array copy, even when replacing a reference. For `ArrayAccess` it updates and returns the same object.
- `array_set_path`
- `array_forget`
- `array_forget_path`
- `array_pull` returns and removes an existing entry, including `null`. An absent key returns the default without attempting removal. Errors removing an existing entry propagate.

Selection and transformation:

- `array_only`
- `array_except`
- `array_where`
- `array_map_with_keys`
- `array_map_recursive`
- `array_filter_null`
- `array_pluck` accepts string and integer names for values and indexes, including numeric names of readable instance properties. Array offsets and `ArrayAccess` take precedence. Missing fields yield `null`. Reading an inaccessible, uninitialized or static property without instance access raises `Error`. Missing or null indexes are skipped. Other indexes must be strings or integers or an `InvalidArgumentException` is thrown. The last value wins for repeated indexes.
- `array_group_by`
- `array_key_by`
- `array_partition`

Structure helpers:

- `array_flatten`
- `array_collapse`
- `array_dot`
- `array_undot`
- `array_divide`
- `array_wrap`
- `array_chunk_by` collects all entries for each group, preserving input keys and order within groups. A recurring group receives additional entries. PHP key rules apply, so `1` and `'1'` share a group and `'01'` remains separate.

Ordering and set-like helpers:

- `array_sort`
- `array_sort_by_int_field` sorts records by an integer field. The default is `priority` in descending order. It retains the original keys and input order for ties. Missing or non-integer field values raise `InvalidArgumentException`.
- `array_sort_recursive` sorts by value when the integer keys cover the entire range from 0 to `count - 1` in any order. It sorts other arrays by key and copies nested arrays. Incompatible comparison types can raise `InvalidArgumentException`.
- `array_shuffle`
- `array_random` returns one value when the count is one. Larger counts return up to the available number of entries with their keys. An empty input or a count below one raises `InvalidArgumentException`.
- `array_unique_by`
- `array_diff_assoc_recursive`
- `array_merge_recursive_distinct`

Predicate helpers:

- `array_contains`
- `array_first`
- `array_last`
- `array_find_key`
- `array_every`
- `array_some`
- `array_exists`
- `array_is_assoc`
- `is_accessible`

Other helpers:

- `array_join` accepts scalars, `null` and `Stringable`. Nested arrays and objects without a string representation raise `InvalidArgumentException`.
- `array_take` with a negative limit returns the tail with original keys, including the entire array for `PHP_INT_MIN`.
- `array_skip`
- `array_query` encodes the prefix as a single raw key, then each key segment and value with `rawurlencode`. Empty branches are omitted. Scalars, `null` and `Stringable` use PHP string conversion, so `false` and `null` produce empty field values. Other leaf types raise `InvalidArgumentException`.
- `to_array`

## Paths and integer keys

`array_path`, `array_path_or_fail`, `array_set_path` and `array_forget_path` first use an existing literal top-level key. Otherwise dots separate path segments. Writes and removals take an array at the root and retain nested `ArrayAccess` objects.

`array_dot` escapes dots in names as `\.` and backslashes as `\\`. It keeps empty segments, empty arrays and sparse integer keys. The optional `$prepend` is an already encoded path. `array_undot` always interprets its keys as paths. It throws `InvalidArgumentException` if two paths identify the same leaf or if a value is also a parent.

```php
use function Componenta\Array\{array_dot, array_undot};

$items = [7 => 'X', 'a' => ['b' => 'Z'], 0 => 'Y', 'a.b' => null];
$flat = array_dot($items); // [7 => 'X', 'a.b' => 'Z', 0 => 'Y', 'a\.b' => null]
$restored = array_undot($flat); // $restored === $items
```

## Conversion

`to_array()` calls `Arrayable::toArray()` first, even when the object also implements `IteratorAggregate` or `Iterator`. For other iterators and iterator aggregates it preserves keys and leaves nested objects intact. Arrays are returned unchanged. Other objects expose their public properties. A `null` input returns `[]` and a scalar becomes a single-element array.

The package does not define serialization policy for domain objects. If an object has application-specific output rules, expose them through `Arrayable` or a serializer layer.
