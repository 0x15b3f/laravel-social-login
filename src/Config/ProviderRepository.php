<?php

namespace SocialLogin\Config;

use Illuminate\Contracts\Cache\Repository as Cache;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Exceptions\UnknownProviderException;

/**
 * Reads the JSON file, lays the package defaults underneath it and resolves
 * the ${ENV} placeholders. Nothing here talks to a provider.
 */
final class ProviderRepository
{
    private ?array $loaded = null;

    public function __construct(
        private readonly string $path,
        private readonly string $defaultsPath,
        private readonly EnvInterpolator $env = new EnvInterpolator(),
        private readonly ?Cache $cache = null,
        private readonly bool $useCache = false,
    ) {
    }

    public function settings(): Settings
    {
        return new Settings($this->load()['settings']);
    }

    /** @return array<string, ProviderConfig> */
    public function all(): array
    {
        return $this->load()['providers'];
    }

    /** @return array<string, ProviderConfig> */
    public function enabled(): array
    {
        return array_filter($this->all(), fn (ProviderConfig $config) => $config->enabled());
    }

    public function has(string $key): bool
    {
        return isset($this->all()[$key]);
    }

    public function find(string $key): ?ProviderConfig
    {
        return $this->all()[$key] ?? null;
    }

    public function get(string $key): ProviderConfig
    {
        return $this->find($key) ?? throw UnknownProviderException::for($key, array_keys($this->all()));
    }

    public function path(): string
    {
        return $this->path;
    }

    /** A fresh install has not published the file yet, and that is not an error. */
    public function exists(): bool
    {
        return is_file($this->path);
    }

    /** @return array{settings: array, providers: array<string, ProviderConfig>} */
    private function load(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $raw = $this->readFile();

        $merged = $this->mergeDefaults((array) ($raw['providers'] ?? []));

        $providers = [];

        foreach ($merged as $key => $values) {
            $providers[(string) $key] = new ProviderConfig((string) $key, $this->env->resolve($values));
        }

        return $this->loaded = [
            'settings' => (array) ($raw['settings'] ?? []),
            'providers' => $providers,
        ];
    }

    private function readFile(): array
    {
        if (! is_file($this->path)) {
            throw new \RuntimeException('The social login JSON file is missing: ' . $this->path);
        }

        $cacheKey = 'social-login:file:' . sha1($this->path . ':' . (string) filemtime($this->path));

        if ($this->useCache && $this->cache !== null) {
            return (array) $this->cache->rememberForever($cacheKey, fn () => $this->decode($this->path));
        }

        return $this->decode($this->path);
    }

    private function decode(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded)) {
            throw new \RuntimeException('The social login JSON file is not valid JSON: ' . $path);
        }

        return $decoded;
    }

    /**
     * The app file wins on every key it sets. Objects merge key by key, lists
     * and scalars replace, which array_replace_recursive gets wrong for lists.
     */
    private function mergeDefaults(array $providers): array
    {
        foreach ($this->defaults() as $key => $default) {
            $providers[$key] = $this->merge($default, (array) ($providers[$key] ?? []));
        }

        return $providers;
    }

    private function merge(array $defaults, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if ($this->mergeable($defaults[$key] ?? null, $value)) {
                $defaults[$key] = $this->merge($defaults[$key], $value);

                continue;
            }

            $defaults[$key] = $value;
        }

        return $defaults;
    }

    private function mergeable(mixed $default, mixed $override): bool
    {
        return is_array($default)
            && is_array($override)
            && ! array_is_list($default)
            && ! array_is_list($override);
    }

    /** @return array<string, array> */
    private function defaults(): array
    {
        $defaults = [];

        foreach (glob($this->defaultsPath . '/*.json') ?: [] as $file) {
            $decoded = json_decode((string) file_get_contents($file), true);

            if (is_array($decoded)) {
                $defaults[basename($file, '.json')] = $decoded;
            }
        }

        return $defaults;
    }
}
