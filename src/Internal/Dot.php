<?php

declare(strict_types=1);

namespace Componenta\Array\Internal;

/** @internal */
final class Dot
{
    /** @param array<array-key, mixed> $target */
    public static function change(array &$target, string $path, mixed $value, bool $remove): void
    {
        $segments = array_key_exists($path, $target) ? [$path] : self::segments($path);
        self::changeAt($target, $segments, $value, $remove);
    }

    /**
     * @param array<array-key, mixed>|\ArrayAccess<mixed, mixed> $target
     * @param-out ($target is array ? array<array-key, mixed> : \ArrayAccess<mixed, mixed>) $target
     * @param non-empty-list<string> $segments
     */
    private static function changeAt(
        array|\ArrayAccess &$target,
        array $segments,
        mixed $value,
        bool $remove,
        int $index = 0,
    ): bool {
        $key = $segments[$index];
        if (!isset($segments[$index + 1])) {
            if ($remove) {
                if (!\Componenta\Array\array_has($target, $key)) {
                    return false;
                }
                unset($target[$key]);
            } else {
                $target[$key] = $value;
            }

            return true;
        }

        $child = $target[$key] ?? null;
        if (!is_array($child) && !$child instanceof \ArrayAccess) {
            if ($remove) {
                return false;
            }
            $child = [];
        }

        $changed = self::changeAt($child, $segments, $value, $remove, $index + 1);
        if ($changed && is_array($child)) {
            $target[$key] = $child;
        }

        return $changed;
    }

    public static function escape(string $key): string
    {
        return strtr($key, ['\\' => '\\\\', '.' => '\\.']);
    }

    /**
     * @param array<array-key, mixed> $items
     * @param array<array-key, mixed> $result
     */
    public static function flatten(array $items, ?string $prefix, array &$result): void
    {
        foreach ($items as $key => $value) {
            $segment = is_int($key) ? (string) $key : self::escape($key);
            $path = $prefix === null ? $segment : $prefix . '.' . $segment;

            if (is_array($value) && $value !== []) {
                self::flatten($value, $path, $result);
            } else {
                $result[$path] = $value;
            }
        }
    }

    /** @return non-empty-list<string> */
    public static function segments(string $path): array
    {
        if (!str_contains($path, '\\')) {
            return explode('.', $path);
        }

        $parts = [];
        $part = '';
        for ($i = 0, $length = strlen($path); $i < $length; ++$i) {
            $char = $path[$i];
            if ($char === '.') {
                $parts[] = $part;
                $part = '';
            } elseif ($char === '\\' && $i + 1 < $length && ($path[$i + 1] === '.' || $path[$i + 1] === '\\')) {
                $part .= $path[++$i];
            } else {
                $part .= $char;
            }
        }
        $parts[] = $part;

        return $parts;
    }
}
