<?php

declare(strict_types=1);

namespace Componenta\Array\Tests;

use ArrayObject;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TypeError;

use function Componenta\Array\array_add;
use function Componenta\Array\array_chunk_by;
use function Componenta\Array\array_collapse;
use function Componenta\Array\array_contains;
use function Componenta\Array\array_diff_assoc_recursive;
use function Componenta\Array\array_divide;
use function Componenta\Array\array_dot;
use function Componenta\Array\array_every;
use function Componenta\Array\array_except;
use function Componenta\Array\array_exists;
use function Componenta\Array\array_filter_null;
use function Componenta\Array\array_find_key;
use function Componenta\Array\array_first;
use function Componenta\Array\array_flatten;
use function Componenta\Array\array_forget;
use function Componenta\Array\array_forget_path;
use function Componenta\Array\array_get;
use function Componenta\Array\array_get_or_fail;
use function Componenta\Array\array_get_typed;
use function Componenta\Array\array_group_by;
use function Componenta\Array\array_has;
use function Componenta\Array\array_has_all;
use function Componenta\Array\array_has_any;
use function Componenta\Array\array_is_assoc;
use function Componenta\Array\array_join;
use function Componenta\Array\array_key_by;
use function Componenta\Array\array_last;
use function Componenta\Array\array_map_recursive;
use function Componenta\Array\array_map_with_keys;
use function Componenta\Array\array_merge_recursive_distinct;
use function Componenta\Array\array_missing;
use function Componenta\Array\array_only;
use function Componenta\Array\array_partition;
use function Componenta\Array\array_path;
use function Componenta\Array\array_path_or_fail;
use function Componenta\Array\array_pluck;
use function Componenta\Array\array_prepend;
use function Componenta\Array\array_pull;
use function Componenta\Array\array_put;
use function Componenta\Array\array_query;
use function Componenta\Array\array_random;
use function Componenta\Array\array_set_path;
use function Componenta\Array\array_shuffle;
use function Componenta\Array\array_skip;
use function Componenta\Array\array_some;
use function Componenta\Array\array_sort;
use function Componenta\Array\array_sort_by_int_field;
use function Componenta\Array\array_sort_recursive;
use function Componenta\Array\array_take;
use function Componenta\Array\array_undot;
use function Componenta\Array\array_unique_by;
use function Componenta\Array\array_where;
use function Componenta\Array\array_wrap;
use function Componenta\Array\is_accessible;

final class ArrayUtilsTest extends TestCase
{
    public function testArrayHasReturnsTrueForExistingKey(): void
    {
        $array = ['name' => 'Martin', 'age' => 30];

        $this->assertTrue(array_has($array, 'name'));
        $this->assertTrue(array_has($array, 'age'));
    }

    public function testArrayHasReturnsFalseForNonExistingKey(): void
    {
        $array = ['name' => 'Martin'];

        $this->assertFalse(array_has($array, 'email'));
    }

    public function testArrayHasReturnsTrueForNullValue(): void
    {
        $array = ['value' => null];

        $this->assertTrue(array_has($array, 'value'));
    }

    public function testArrayHasWorksWithArrayAccess(): void
    {
        $arrayObject = new ArrayObject(['key' => 'value']);

        $this->assertTrue(array_has($arrayObject, 'key'));
        $this->assertFalse(array_has($arrayObject, 'missing'));
    }

    public function testArrayHasAnyReturnsTrueIfAnyKeyExists(): void
    {
        $array = ['name' => 'Martin', 'age' => 30];

        $this->assertTrue(array_has_any($array, ['email', 'age']));
        $this->assertTrue(array_has_any($array, ['name']));
    }

    public function testArrayHasAnyReturnsFalseIfNoKeysExist(): void
    {
        $array = ['name' => 'Martin'];

        $this->assertFalse(array_has_any($array, ['email', 'phone']));
    }

    public function testArrayHasAllReturnsTrueIfAllKeysExist(): void
    {
        $array = ['name' => 'Martin', 'age' => 30, 'email' => 'test@example.com'];

        $this->assertTrue(array_has_all($array, ['name', 'age']));
        $this->assertTrue(array_has_all($array, ['name', 'age', 'email']));
    }

    public function testArrayHasAllReturnsFalseIfAnyKeyMissing(): void
    {
        $array = ['name' => 'Martin'];

        $this->assertFalse(array_has_all($array, ['name', 'email']));
    }

    public function testArrayMissingReturnsTrueForNonExistingKey(): void
    {
        $array = ['name' => 'Martin'];

        $this->assertTrue(array_missing($array, 'email'));
    }

    public function testArrayMissingReturnsFalseForExistingKey(): void
    {
        $array = ['name' => 'Martin'];

        $this->assertFalse(array_missing($array, 'name'));
    }

    public function testArrayContainsFindsPrimitiveValue(): void
    {
        $array = [1, 2, 3, 4, 5];

        $this->assertTrue(array_contains($array, 3));
        $this->assertFalse(array_contains($array, 10));
    }

    public function testArrayContainsUsesStrictComparisonByDefault(): void
    {
        $array = [1, 2, 3, '4'];

        $this->assertFalse(array_contains($array, 4));
        $this->assertTrue(array_contains($array, '4'));
    }

    public function testArrayContainsSupportsNonStrictComparison(): void
    {
        $array = [1, 2, 3, '4'];

        $this->assertTrue(array_contains($array, 4, false));
    }

    public function testArrayGetReturnsValueForExistingKey(): void
    {
        $array = ['name' => 'Martin', 'age' => 30];

        $this->assertSame('Martin', array_get($array, 'name'));
        $this->assertSame(30, array_get($array, 'age'));
    }

    public function testArrayGetReturnsDefaultForMissingKey(): void
    {
        $array = ['name' => 'Martin'];

        $this->assertNull(array_get($array, 'email'));
        $this->assertSame('default', array_get($array, 'email', 'default'));
    }

    public function testArrayGetReturnsNullValueNotDefault(): void
    {
        $array = ['value' => null];

        $this->assertNull(array_get($array, 'value', 'default'));
    }

    public function testArrayGetTypedReturnsValueOfCorrectType(): void
    {
        $array = ['name' => 'Martin', 'age' => 30, 'active' => true];

        $this->assertSame('Martin', array_get_typed($array, 'name', 'string'));
        $this->assertSame(30, array_get_typed($array, 'age', 'int'));
        $this->assertTrue(array_get_typed($array, 'active', 'bool'));
    }

    public function testArrayGetTypedThrowsExceptionForMissingKey(): void
    {
        $array = ['name' => 'Martin'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Key "email" does not exist');

        array_get_typed($array, 'email', 'string');
    }

    public function testArrayGetTypedThrowsExceptionForWrongType(): void
    {
        $array = ['age' => 30];

        $this->expectException(TypeError::class);
        $this->expectExceptionMessage('Expected type "string" for key "age", got "int"');

        array_get_typed($array, 'age', 'string');
    }

    public function testArrayGetTypedWorksWithClassTypes(): void
    {
        $object = new ArrayObject([]);
        $array = ['object' => $object];

        $result = array_get_typed($array, 'object', ArrayObject::class);

        $this->assertSame($object, $result);
    }

    public function testArrayGetOrFailReturnsValueForExistingKey(): void
    {
        $array = ['key' => 'value'];

        $this->assertSame('value', array_get_or_fail($array, 'key'));
    }

    public function testArrayGetOrFailThrowsExceptionForMissingKey(): void
    {
        $array = ['key' => 'value'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Required key "missing" does not exist');

        array_get_or_fail($array, 'missing');
    }

    public function testArrayGetOrFailThrowsExceptionWithCustomMessage(): void
    {
        $array = ['key' => 'value'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Custom error message');

        array_get_or_fail($array, 'missing', 'Custom error message');
    }

    public function testArrayPathReturnsValueFromNestedArray(): void
    {
        $array = [
            'user' => [
                'profile' => [
                    'name' => 'Martin'
                ]
            ]
        ];

        $this->assertSame('Martin', array_path($array, 'user.profile.name'));
    }

    public function testArrayPathReturnsDefaultForMissingPath(): void
    {
        $array = ['user' => ['name' => 'Martin']];

        $this->assertNull(array_path($array, 'user.email'));
        $this->assertSame('default', array_path($array, 'user.email', 'default'));
    }

    public function testArrayPathHandlesDirectKey(): void
    {
        $array = ['user.profile.name' => 'Martin'];

        $this->assertSame('Martin', array_path($array, 'user.profile.name'));
    }

    public function testArrayPathOrFailReturnsValueForExistingPath(): void
    {
        $array = ['user' => ['name' => 'Martin']];

        $this->assertSame('Martin', array_path_or_fail($array, 'user.name'));
    }

    public function testArrayPathOrFailThrowsExceptionForMissingPath(): void
    {
        $array = ['user' => ['name' => 'Martin']];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Required path "user.email" does not exist');

        array_path_or_fail($array, 'user.email');
    }

    public function testArrayOnlyReturnsOnlySpecifiedKeys(): void
    {
        $array = ['name' => 'Martin', 'age' => 30, 'email' => 'test@example.com'];

        $result = array_only($array, ['name', 'age']);

        $this->assertSame(['name' => 'Martin', 'age' => 30], $result);
    }

    public function testArrayOnlyIgnoresMissingKeys(): void
    {
        $array = ['name' => 'Martin'];

        $result = array_only($array, ['name', 'email']);

        $this->assertSame(['name' => 'Martin'], $result);
    }

    public function testArrayExceptReturnsArrayWithoutSpecifiedKeys(): void
    {
        $array = ['name' => 'Martin', 'age' => 30, 'email' => 'test@example.com'];

        $result = array_except($array, ['age', 'email']);

        $this->assertSame(['name' => 'Martin'], $result);
    }

    public function testArrayPutSetsValueInArray(): void
    {
        $array = ['name' => 'Martin'];
        array_put($array, 'age', 30);

        $this->assertSame(['name' => 'Martin', 'age' => 30], $array);
    }

    public function testArrayPutOverwritesExistingValue(): void
    {
        $array = ['name' => 'Martin'];
        array_put($array, 'name', 'Anna');

        $this->assertSame(['name' => 'Anna'], $array);
    }

    public function testArrayAddAddsValueIfKeyDoesNotExist(): void
    {
        $array = ['name' => 'Martin'];
        array_add($array, 'age', 30);

        $this->assertSame(['name' => 'Martin', 'age' => 30], $array);
    }

    public function testArrayAddDoesNotOverwriteExistingValue(): void
    {
        $array = ['name' => 'Martin'];
        array_add($array, 'name', 'Anna');

        $this->assertSame(['name' => 'Martin'], $array);
    }

    public function testArraySetPathCreatesNestedStructure(): void
    {
        $array = [];
        array_set_path($array, 'user.profile.name', 'Martin');

        $this->assertSame(['user' => ['profile' => ['name' => 'Martin']]], $array);
    }

    public function testArraySetPathOverwritesExistingValue(): void
    {
        $array = ['user' => ['name' => 'Martin']];
        array_set_path($array, 'user.name', 'Anna');

        $this->assertSame(['user' => ['name' => 'Anna']], $array);
    }

    public function testArrayForgetRemovesKeyFromArray(): void
    {
        $array = ['name' => 'Martin', 'age' => 30];
        array_forget($array, 'age');

        $this->assertSame(['name' => 'Martin'], $array);
    }

    public function testArrayForgetWorksWithArrayAccess(): void
    {
        $arrayObject = new ArrayObject(['key' => 'value']);
        array_forget($arrayObject, 'key');

        $this->assertFalse(isset($arrayObject['key']));
    }

    public function testArrayForgetPathRemovesNestedValue(): void
    {
        $array = ['user' => ['profile' => ['name' => 'Martin', 'age' => 30]]];
        array_forget_path($array, 'user.profile.name');

        $this->assertSame(['user' => ['profile' => ['age' => 30]]], $array);
    }

    public function testArrayPullReturnsAndRemovesValue(): void
    {
        $array = ['name' => 'Martin', 'age' => 30];
        $value = array_pull($array, 'age');

        $this->assertSame(30, $value);
        $this->assertSame(['name' => 'Martin'], $array);
    }

    public function testArrayPullReturnsDefaultForMissingKey(): void
    {
        $array = ['name' => 'Martin'];
        $value = array_pull($array, 'age', 25);

        $this->assertSame(25, $value);
        $this->assertSame(['name' => 'Martin'], $array);
    }

    public function testArrayPrependAddsElementToBeginning(): void
    {
        $array = [2, 3, 4];
        $result = array_prepend($array, 1);

        $this->assertSame([1, 2, 3, 4], $result);
    }

    public function testArrayPrependAddsElementWithKey(): void
    {
        $array = ['b' => 2];
        $result = array_prepend($array, 1, 'a');

        $this->assertSame(['a' => 1, 'b' => 2], $result);
    }

    public function testArrayFlattenFlattensNestedArray(): void
    {
        $array = [1, [2, [3, 4]], 5];
        $result = array_flatten($array);

        $this->assertSame([1, 2, 3, 4, 5], $result);
    }

    public function testArrayFlattenRespectsDepthLimit(): void
    {
        $array = [1, [2, [3, 4]], 5];
        $result = array_flatten($array, 1);

        $this->assertSame([1, 2, [3, 4], 5], $result);
    }

    public function testArrayCollapseCollapsesArrayOfArrays(): void
    {
        $array = [['a' => 1], ['b' => 2], ['c' => 3]];
        $result = array_collapse($array);

        $this->assertSame(['a' => 1, 'b' => 2, 'c' => 3], $result);
    }

    public function testArrayCollapseIgnoresNonArrayValues(): void
    {
        $array = [['a' => 1], 'string', ['b' => 2]];
        $result = array_collapse($array);

        $this->assertSame(['a' => 1, 'b' => 2], $result);
    }

    public function testArrayDotConvertsToFlatArrayWithDotKeys(): void
    {
        $array = ['user' => ['profile' => ['name' => 'Martin']]];
        $result = array_dot($array);

        $this->assertSame(['user.profile.name' => 'Martin'], $result);
    }

    public function testArrayUndotConvertsBackToNestedArray(): void
    {
        $array = ['user.profile.name' => 'Martin'];
        $result = array_undot($array);

        $this->assertSame(['user' => ['profile' => ['name' => 'Martin']]], $result);
    }

    public function testArrayDivideReturnsKeysAndValues(): void
    {
        $array = ['a' => 1, 'b' => 2, 'c' => 3];
        [$keys, $values] = array_divide($array);

        $this->assertSame(['a', 'b', 'c'], $keys);
        $this->assertSame([1, 2, 3], $values);
    }

    public function testArrayWhereFiltersElementsByCallback(): void
    {
        $array = [1, 2, 3, 4, 5];
        $result = array_where($array, fn($value) => $value > 2);

        $this->assertSame([2 => 3, 3 => 4, 4 => 5], $result);
    }

    public function testArrayFirstReturnsFirstElement(): void
    {
        $array = [1, 2, 3];
        $result = array_first($array);

        $this->assertSame(1, $result);
    }

    public function testArrayFirstReturnsFirstMatchingElement(): void
    {
        $array = [1, 2, 3, 4, 5];
        $result = array_first($array, fn($value) => $value > 2);

        $this->assertSame(3, $result);
    }

    public function testArrayFirstReturnsDefaultForEmptyArray(): void
    {
        $result = array_first([], null, 'default');

        $this->assertSame('default', $result);
    }

    public function testArrayLastReturnsLastElement(): void
    {
        $array = [1, 2, 3];
        $result = array_last($array);

        $this->assertSame(3, $result);
    }

    public function testArrayLastReturnsLastMatchingElement(): void
    {
        $array = [1, 2, 3, 4, 5];
        $result = array_last($array, fn($value) => $value < 4);

        $this->assertSame(3, $result);
    }

    public function testArrayPluckExtractsValuesFromArrayOfArrays(): void
    {
        $array = [
            ['id' => 1, 'name' => 'Martin'],
            ['id' => 2, 'name' => 'Anna'],
        ];
        $result = array_pluck($array, 'name');

        $this->assertSame(['Martin', 'Anna'], $result);
    }

    public function testArrayPluckExtractsValuesWithKeyIndex(): void
    {
        $array = [
            ['id' => 1, 'name' => 'Martin'],
            ['id' => 2, 'name' => 'Anna'],
        ];
        $result = array_pluck($array, 'name', 'id');

        $this->assertSame([1 => 'Martin', 2 => 'Anna'], $result);
    }

    public function testArrayWrapWrapsNonArrayValue(): void
    {
        $result = array_wrap('value');

        $this->assertSame(['value'], $result);
    }

    public function testArrayWrapReturnsArrayUnchanged(): void
    {
        $array = [1, 2, 3];
        $result = array_wrap($array);

        $this->assertSame($array, $result);
    }

    public function testIsAccessibleReturnsTrueForArray(): void
    {
        $this->assertTrue(is_accessible([]));
        $this->assertTrue(is_accessible(['key' => 'value']));
    }

    public function testIsAccessibleReturnsTrueForArrayAccess(): void
    {
        $this->assertTrue(is_accessible(new ArrayObject()));
    }

    public function testIsAccessibleReturnsFalseForOtherTypes(): void
    {
        $this->assertFalse(is_accessible('string'));
        $this->assertFalse(is_accessible(123));
        $this->assertFalse(is_accessible(new \stdClass()));
    }

    public function testArrayExistsReturnsTrueForNonEmptyArray(): void
    {
        $this->assertTrue(array_exists([1, 2, 3]));
        $this->assertTrue(array_exists(['key' => 'value']));
    }

    public function testArrayExistsReturnsFalseForEmptyArrayOrNonArray(): void
    {
        $this->assertFalse(array_exists([]));
        $this->assertFalse(array_exists('string'));
        $this->assertFalse(array_exists(null));
    }

    public function testArrayIsAssocReturnsTrueForAssociativeArray(): void
    {
        $this->assertTrue(array_is_assoc(['a' => 1, 'b' => 2]));
        $this->assertTrue(array_is_assoc([1 => 'a', 0 => 'b']));
    }

    public function testArrayIsAssocReturnsFalseForListArray(): void
    {
        $this->assertFalse(array_is_assoc([1, 2, 3]));
        $this->assertFalse(array_is_assoc([]));
    }

    public function testArrayGroupByGroupsElementsByCallback(): void
    {
        $array = [
            ['type' => 'fruit', 'name' => 'apple'],
            ['type' => 'vegetable', 'name' => 'carrot'],
            ['type' => 'fruit', 'name' => 'banana'],
        ];
        $result = array_group_by($array, fn($item) => $item['type']);

        $this->assertCount(2, $result);
        $this->assertCount(2, $result['fruit']);
        $this->assertCount(1, $result['vegetable']);
    }

    public function testArrayKeyByCreatesAssociativeArrayUsingCallback(): void
    {
        $array = [
            ['id' => 1, 'name' => 'Martin'],
            ['id' => 2, 'name' => 'Anna'],
        ];
        $result = array_key_by($array, fn($item) => $item['id']);

        $this->assertArrayHasKey(1, $result);
        $this->assertArrayHasKey(2, $result);
        $this->assertSame('Martin', $result[1]['name']);
    }

    public function testArrayMapWithKeysAppliesCallbackPreservingKeys(): void
    {
        $array = ['a' => 1, 'b' => 2, 'c' => 3];
        $result = array_map_with_keys($array, fn($value) => $value * 2);

        $this->assertSame(['a' => 2, 'b' => 4, 'c' => 6], $result);
    }

    public function testArrayEveryReturnsTrueIfAllMatch(): void
    {
        $array = [2, 4, 6, 8];
        $result = array_every($array, fn($value) => $value % 2 === 0);

        $this->assertTrue($result);
    }

    public function testArrayEveryReturnsFalseIfAnyDoesNotMatch(): void
    {
        $array = [2, 4, 5, 8];
        $result = array_every($array, fn($value) => $value % 2 === 0);

        $this->assertFalse($result);
    }

    public function testArraySomeReturnsTrueIfAnyMatches(): void
    {
        $array = [1, 3, 4, 5];
        $result = array_some($array, fn($value) => $value % 2 === 0);

        $this->assertTrue($result);
    }

    public function testArraySomeReturnsFalseIfNoneMatch(): void
    {
        $array = [1, 3, 5, 7];
        $result = array_some($array, fn($value) => $value % 2 === 0);

        $this->assertFalse($result);
    }

    public function testArrayPartitionSplitsArrayByCondition(): void
    {
        $array = [1, 2, 3, 4, 5];
        [$even, $odd] = array_partition($array, fn($value) => $value % 2 === 0);

        $this->assertSame([1 => 2, 3 => 4], $even);
        $this->assertSame([0 => 1, 2 => 3, 4 => 5], $odd);
    }

    public function testArrayRandomReturnsRandomElement(): void
    {
        $array = [1, 2, 3, 4, 5];
        $result = array_random($array);

        $this->assertContains($result, $array);
    }

    public function testArrayRandomReturnsMultipleElements(): void
    {
        $array = [1, 2, 3, 4, 5];
        $result = array_random($array, 3);

        $this->assertIsArray($result);
        $this->assertCount(3, $result);
    }

    public function testArrayRandomThrowsExceptionForInvalidCount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Count must be at least 1');

        array_random([1, 2, 3], 0);
    }

    public function testArrayShuffleShufflesArrayPreservingKeys(): void
    {
        $array = ['a' => 1, 'b' => 2, 'c' => 3];
        $result = array_shuffle($array);

        $this->assertArrayHasKey('a', $result);
        $this->assertArrayHasKey('b', $result);
        $this->assertArrayHasKey('c', $result);
        $this->assertSame(1, $result['a']);
    }

    public function testArraySortSortsArrayPreservingKeys(): void
    {
        $array = ['a' => 3, 'b' => 1, 'c' => 2];
        $result = array_sort($array, fn($a, $b) => $a <=> $b);

        $this->assertSame(['b' => 1, 'c' => 2, 'a' => 3], $result);
    }

    public function testArraySortSortsDescending(): void
    {
        $array = ['a' => 1, 'b' => 2, 'c' => 3];
        $result = array_sort($array, fn($a, $b) => $a <=> $b, true);

        $this->assertSame(['c' => 3, 'b' => 2, 'a' => 1], $result);
    }

    public function testArraySortByIntFieldDefaultsToDescendingPriorityAndPreservesKeysAndTies(): void
    {
        $rows = [
            'lowest' => ['priority' => PHP_INT_MIN, 'value' => 'low'],
            21 => ['priority' => PHP_INT_MAX, 'value' => 'first tie'],
            'near-highest' => ['priority' => PHP_INT_MAX - 1, 'value' => 'near'],
            4 => ['priority' => PHP_INT_MAX, 'value' => 'second tie'],
        ];

        $sorted = array_sort_by_int_field($rows);

        $this->assertSame([
            21 => ['priority' => PHP_INT_MAX, 'value' => 'first tie'],
            4 => ['priority' => PHP_INT_MAX, 'value' => 'second tie'],
            'near-highest' => ['priority' => PHP_INT_MAX - 1, 'value' => 'near'],
            'lowest' => ['priority' => PHP_INT_MIN, 'value' => 'low'],
        ], $sorted);
        $this->assertSame(['lowest', 21, 'near-highest', 4], array_keys($rows));
    }

    public function testArraySortByIntFieldCanSortAscendingByAnotherField(): void
    {
        $rows = [
            8 => ['rank' => PHP_INT_MIN + 1, 'priority' => 3],
            'first' => ['rank' => PHP_INT_MIN, 'priority' => 1],
            2 => ['rank' => PHP_INT_MIN, 'priority' => 10],
        ];

        $this->assertSame(['first', 2, 8], array_keys(array_sort_by_int_field($rows, 'rank', descending: false)));
    }

    public function testArraySortByIntFieldAcceptsAnIntegerFieldKey(): void
    {
        $rows = ['low' => [1], 'high' => [2]];

        $this->assertSame(['high' => [2], 'low' => [1]], array_sort_by_int_field($rows, 0));
    }

    public function testArraySortByIntFieldReturnsAnEmptyArrayForEmptyInput(): void
    {
        $this->assertSame([], array_sort_by_int_field([]));
    }

    #[DataProvider('invalidIntFieldRows')]
    public function testArraySortByIntFieldRejectsInvalidRows(mixed $row): void
    {
        $this->expectException(InvalidArgumentException::class);

        array_sort_by_int_field(['invalid' => $row]);
    }

    public static function invalidIntFieldRows(): iterable
    {
        yield 'missing field' => [[]];
        yield 'numeric string' => [['priority' => '10']];
        yield 'float' => [['priority' => 10.0]];
        yield 'null' => [['priority' => null]];
        yield 'object instead of a row' => [(object) ['priority' => 10]];
    }

    public function testArraySortRecursiveSortsNestedArrays(): void
    {
        $array = ['z' => 3, 'a' => ['c' => 2, 'a' => 1]];
        $result = array_sort_recursive($array);

        $this->assertSame(['a' => ['a' => 1, 'c' => 2], 'z' => 3], $result);
    }

    public function testArrayJoinJoinsElementsWithGlue(): void
    {
        $array = ['apple', 'banana', 'orange'];
        $result = array_join($array, ', ');

        $this->assertSame('apple, banana, orange', $result);
    }

    public function testArrayJoinUsesLastGlueForLastElement(): void
    {
        $array = ['apple', 'banana', 'orange'];
        $result = array_join($array, ', ', ' and ');

        $this->assertSame('apple, banana and orange', $result);
    }

    public function testArrayChunkByChunksArrayByCallbackResult(): void
    {
        $array = [1, 2, 2, 3, 3, 3, 4];
        $result = array_chunk_by($array, fn($value) => $value);

        $this->assertCount(4, $result);
        $this->assertCount(1, $result[1]);
        $this->assertCount(2, $result[2]);
        $this->assertCount(3, $result[3]);
    }

    public function testArrayTakeTakesFirstNElements(): void
    {
        $array = [1, 2, 3, 4, 5];
        $result = array_take($array, 3);

        $this->assertSame([1, 2, 3], $result);
    }

    public function testArrayTakeTakesLastNElementsWithNegativeLimit(): void
    {
        $array = [1, 2, 3, 4, 5];
        $result = array_take($array, -2);

        $this->assertSame([3 => 4, 4 => 5], $result);
    }

    public function testArraySkipSkipsFirstNElements(): void
    {
        $array = [1, 2, 3, 4, 5];
        $result = array_skip($array, 2);

        $this->assertSame([2 => 3, 3 => 4, 4 => 5], $result);
    }

    public function testArrayUniqueByRemovesDuplicatesByCallback(): void
    {
        $array = [
            ['id' => 1, 'type' => 'A'],
            ['id' => 2, 'type' => 'B'],
            ['id' => 3, 'type' => 'A'],
        ];
        $result = array_unique_by($array, fn($item) => $item['type']);

        $this->assertCount(2, $result);
    }

    public function testArrayDiffAssocRecursiveComparesNestedArrays(): void
    {
        $array1 = ['a' => 1, 'b' => ['c' => 2, 'd' => 3]];
        $array2 = ['a' => 1, 'b' => ['c' => 2, 'd' => 4]];
        $result = array_diff_assoc_recursive($array1, $array2);

        $this->assertSame(['b' => ['d' => 3]], $result);
    }

    public function testArrayMergeRecursiveDistinctMergesNestedArrays(): void
    {
        $array1 = ['a' => 1, 'b' => ['c' => 2]];
        $array2 = ['a' => 2, 'b' => ['d' => 3]];
        $result = array_merge_recursive_distinct($array1, $array2);

        $this->assertSame(['a' => 2, 'b' => ['c' => 2, 'd' => 3]], $result);
    }

    public function testArrayQueryBuildsQueryString(): void
    {
        $array = ['name' => 'Martin', 'age' => 30];
        $result = array_query($array);

        $this->assertSame('name=Martin&age=30', $result);
    }

    public function testArrayQueryHandlesNestedArrays(): void
    {
        $array = ['user' => ['name' => 'Martin', 'age' => 30]];
        $result = array_query($array);

        $this->assertStringContainsString('user[name]=Martin', $result);
        $this->assertStringContainsString('user[age]=30', $result);

        parse_str($result, $parsed);
        $this->assertSame('Martin', $parsed['user']['name']);
        $this->assertSame('30', $parsed['user']['age']);
    }

    public function testArrayQueryHandlesSpecialCharacters(): void
    {
        $array = ['name' => 'Martin & Anna', 'email' => 'test+user@example.com'];
        $result = array_query($array);

        parse_str($result, $parsed);
        $this->assertSame($array, $parsed);
    }

    public function testArrayMapRecursiveAppliesCallbackRecursively(): void
    {
        $array = ['a' => 1, 'b' => ['c' => 2, 'd' => 3]];
        $result = array_map_recursive($array, fn($value) => $value * 2);

        $this->assertSame(['a' => 2, 'b' => ['c' => 4, 'd' => 6]], $result);
    }

    public function testArrayFindKeyReturnsKeyOfFirstMatch(): void
    {
        $array = ['a' => 1, 'b' => 2, 'c' => 3];
        $result = array_find_key($array, fn($value) => $value > 1);

        $this->assertSame('b', $result);
    }

    public function testArrayFindKeyReturnsNullIfNoMatch(): void
    {
        $array = ['a' => 1, 'b' => 2, 'c' => 3];
        $result = array_find_key($array, fn($value) => $value > 10);

        $this->assertNull($result);
    }

    public function testArrayFilterNullRemovesNullValues(): void
    {
        $array = [1, null, 2, null, 3];
        $result = array_filter_null($array);

        $this->assertSame([0 => 1, 2 => 2, 4 => 3], $result);
    }
}
