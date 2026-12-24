# Componenta Array

Набор функций для безопасной работы с массивами: проверка ключей, чтение вложенных значений, фильтрация, маппинг, сортировка, группировка, рекурсивные преобразования, сборка query-string и преобразование значений в обычный массив.

Используйте пакет, когда библиотеке нужны предсказуемые утилиты для массивов без крупного collection-компонента.

## Установка

Требуется PHP 8.5 или новее.

```bash
composer require componenta/array
```

## Связанные пакеты

| Пакет | Зачем нужен здесь |
|---|---|
| `componenta/arrayable` | `to_array()` получает массивное представление объекта через `Componenta\Arrayable\Arrayable`. |
| `componenta/types` | `array_get_typed()` проверяет категорию значения через `Componenta\Types\ValueType`. |
| `componenta/config` | Часто использует вложенные массивы и точечные пути, но сам доступ к конфигурации остаётся в `componenta/config`. |

## Использование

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

## Группы функций

Проверка и чтение:

- `array_has` считает ключ со значением `null` в массиве существующим. У `ArrayAccess` вызывает `offsetExists()` один раз.
- `array_has_any`
- `array_has_all`
- `array_missing`
- `array_get`
- `array_get_typed` принимает вариант `ValueType` или имя класса либо интерфейса, например `ArrayAccess::class`. Возвращает исходное значение без преобразования. Для `ValueType::Callable` проверяется возможность вызова. Для `ValueType::String`, `Array` и `Object` учитывается исходный тип, даже если значение можно вызвать. Отсутствие ключа вызывает `InvalidArgumentException`, несовпадение типа вызывает `TypeError`. `ValueType::Resource` принимает открытые и закрытые дескрипторы. Если нужен открытый ресурс, проверьте его через `is_resource($value)`.
- `array_get_or_fail`
- `array_path`
- `array_path_or_fail`

Изменение:

- `array_put`
- `array_add`
- `array_set` принимает строковый или целочисленный ключ. Для массива возвращает изменённую копию, даже если заменяемый элемент был ссылкой. Переданный объект `ArrayAccess` изменяет на месте и возвращает его.
- `array_set_path`
- `array_forget`
- `array_forget_path`
- `array_pull` возвращает и удаляет существующее значение, включая `null`. При отсутствии ключа возвращает значение по умолчанию без попытки удаления. Ошибки удаления существующей записи передаются вызывающему коду.

Выборка и преобразование:

- `array_only`
- `array_except`
- `array_where`
- `array_map_with_keys`
- `array_map_recursive`
- `array_filter_null`
- `array_pluck` принимает строки и целые числа для выбора значений и индексов, включая числовые имена доступных свойств. Сначала проверяются элементы массива или `ArrayAccess`. Отсутствующее поле даёт `null`. Чтение недоступного, неинициализированного или статического свойства без доступа через экземпляр вызывает `Error`. Отсутствующий индекс и `null` пропускаются. Индекс другого типа, кроме строки или целого, вызывает `InvalidArgumentException`. Для повторного индекса остаётся последнее значение.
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
- `array_chunk_by` объединяет все элементы одной группы, сохраняя исходные ключи и порядок внутри неё. Повтор группы после других меток дополняет её. Метки подчиняются правилам ключей PHP, поэтому `1` и `'1'` относятся к одной группе, а `'01'` остаётся отдельной.

Сортировка и сравнение наборов:

- `array_sort`
- `array_sort_by_int_field` сортирует записи по целочисленному полю. По умолчанию используется поле `priority` и сортировка по убыванию. Функция сохраняет исходные ключи и порядок записей при равных значениях. Отсутствие поля или значение другого типа вызывает `InvalidArgumentException`.
- `array_sort_recursive` сортирует по значениям наборы с полным диапазоном целых ключей от 0 до `count - 1` в любом порядке. Прочие массивы сортирует по ключам. Вложенные массивы копируются. Сравнение несовместимых типов может вызвать `InvalidArgumentException`.
- `array_shuffle`
- `array_random` возвращает одно значение при количестве 1. При большем количестве возвращает до указанного числа элементов с исходными ключами. Пустой массив или количество меньше единицы вызывают `InvalidArgumentException`.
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

- `array_join` принимает скаляры, `null` и `Stringable`. Вложенный массив или объект без строкового представления вызывает `InvalidArgumentException`.
- `array_take` при отрицательном лимите выбирает хвост с исходными ключами, включая весь массив при `PHP_INT_MIN`.
- `array_skip`
- `array_query` кодирует префикс как один исходный ключ, затем каждый сегмент имени и значение через `rawurlencode`. Пустые ветви пропускаются. Скаляры, `null` и `Stringable` преобразуются в строки по правилам PHP, поэтому `false` и `null` дают пустые значения. Прочие листья вызывают `InvalidArgumentException`.
- `to_array`

## Пути и числовые ключи

`array_path`, `array_path_or_fail`, `array_set_path` и `array_forget_path` сначала выбирают существующий буквальный ключ верхнего уровня. Иначе точка разделяет сегменты пути. При записи и удалении корнем служит массив, а вложенные объекты `ArrayAccess` сохраняются.

`array_dot` экранирует точку внутри имени как `\.`, обратную косую черту как `\\`. Функция сохраняет пустые сегменты, пустые массивы и разреженные целые ключи. Аргумент `$prepend` принимает уже записанный путь. `array_undot` всегда разбирает входные ключи как пути. Если два пути задают один лист или одно поле оказывается одновременно значением и родителем, функция выбрасывает `InvalidArgumentException`.

```php
use function Componenta\Array\{array_dot, array_undot};

$items = [7 => 'X', 'a' => ['b' => 'Z'], 0 => 'Y', 'a.b' => null];
$flat = array_dot($items); // [7 => 'X', 'a.b' => 'Z', 0 => 'Y', 'a\.b' => null]
$restored = array_undot($flat); // $restored === $items
```

## Преобразование в массив

`to_array()` сначала вызывает `Arrayable::toArray()`, даже если объект также реализует `IteratorAggregate` или `Iterator`. При обходе других итераторов и агрегатов итераторов сохраняются ключи и сами вложенные объекты. Массив возвращается без изменений. Для остальных объектов функция возвращает их публичные свойства. Из `null` получается `[]`, из скалярного значения — массив с одним элементом.

Пакет не определяет правила сериализации доменных объектов. Если у объекта есть прикладные правила вывода, раскрывайте их через `Arrayable` или слой сериализации.
