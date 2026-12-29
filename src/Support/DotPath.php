<?php

namespace SocialLogin\Support;

final class DotPath
{
    /**
     * Reads "picture.data.url" or "images.0.url" out of a decoded payload.
     */
    public static function get(array $data, ?string $path, mixed $default = null): mixed
    {
        if ($path === null || $path === '') {
            return $default;
        }

        $cursor = $data;

        foreach (explode('.', $path) as $segment) {
            if (is_array($cursor) && array_key_exists($segment, $cursor)) {
                $cursor = $cursor[$segment];
                continue;
            }

            return $default;
        }

        return $cursor === null ? $default : $cursor;
    }

    public static function string(array $data, ?string $path): ?string
    {
        $value = self::get($data, $path);

        if ($value === null || is_array($value)) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    public static function bool(array $data, ?string $path): bool
    {
        $value = self::get($data, $path);

        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }
}
