<?php

namespace SocialLogin\Config;

/**
 * Turns "${GOOGLE_CLIENT_ID}" and "${GITLAB_URL:-https://gitlab.com}" into
 * their values. Secrets stay in the environment, never in the JSON file.
 */
final class EnvInterpolator
{
    private const PATTERN = '/\$\{([A-Z0-9_]+)(?::-([^}]*))?\}/';

    public function resolve(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($item) => $this->resolve($item), $value);
        }

        if (! is_string($value) || ! str_contains($value, '${')) {
            return $value;
        }

        $resolved = preg_replace_callback(self::PATTERN, function (array $match) {
            $env = $this->read($match[1]);

            return $env ?? ($match[2] ?? '');
        }, $value);

        return $resolved;
    }

    private function read(string $name): ?string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
