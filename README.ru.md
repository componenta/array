# Componenta Array

Набор функций для безопасной работы с массивами: проверка ключей, чтение вложенных значений, фильтрация, маппинг, сортировка, группировка, рекурсивные преобразования, сборка query-string и преобразование значений в обычный массив.

Используйте пакет, когда библиотеке нужны предсказуемые утилиты для массивов без крупного collection-компонента.

## Установка

```bash
composer require componenta/array
```

## Связанные пакеты

| Пакет | Зачем нужен здесь |
|---|---|
| `componenta/arrayable` | `to_array()` использует `ArrayableInterface`, если объект умеет раскрывать массивное представление. |
| `componenta/config` | Часто использует вложенные массивы и точечные пути, но сам доступ к конфигурации остаётся в `componenta/config`. |

## Использование

```php
use function Componenta\Array\array_get;
use function Componenta\Array\array_path;
use function Componenta\Array\array_set_path;

$data = ['user' => ['name' => 'Ada']];

$name = array_path($data, 'user.name');       // "Ada"
$missing = array_get($data, 'email', 'none'); // "none"

array_set_path($data, 'user.email', 'ada@example.com');
```

## Группы функций

Проверка и чтение:

- `array_has`
- `array_has_any`
- `array_has_all`
- `array_missing`
- `array_get`
- `array_get_typed`
- `array_get_or_fail`
- `array_path`
- `array_path_or_fail`

Изменение:

- `array_put`
- `array_add`
- `array_set`
- `array_set_path`
- `array_forget`
- `array_forget_path`
- `array_pull`

Выборка и преобразование:

- `array_only`
- `array_except`
- `array_where`
- `array_map_with_keys`
- `array_map_recursive`
- `array_filter_null`
- `array_pluck`
- `array_group_by`
- `array_key_by`
- `array_partition`

Структура:

- `array_flatten`
- `array_collapse`
- `array_dot`
- `array_undot`
- `array_divide`
- `array_wrap`
- `array_chunk_by`

Сортировка и сравнение наборов:

- `array_sort`
- `array_sort_by_int_field` сортирует записи по целочисленному полю. По умолчанию используется поле `priority` и сортировка по убыванию. Функция сохраняет исходные ключи и порядок записей при равных значениях. Отсутствие поля или значение другого типа вызывает `InvalidArgumentException`.
- `array_sort_recursive`
- `array_shuffle`
- `array_random`
- `array_unique_by`
- `array_diff_assoc_recursive`
- `array_merge_recursive_distinct`

Предикаты:

- `array_contains`
- `array_first`
- `array_last`
- `array_find_key`
- `array_every`
- `array_some`
- `array_exists`
- `array_is_assoc`
- `is_accessible`

Прочее:

- `array_join`
- `array_take`
- `array_skip`
- `array_query`
- `to_array`

## Преобразование в массив

`to_array()` понимает массивы, объекты, итераторы, iterator aggregates и `Componenta\Arrayable\Arrayable`.

Пакет не определяет правила сериализации доменных объектов. Если у объекта есть прикладные правила вывода, раскрывайте их через `Arrayable` или слой сериализации.
