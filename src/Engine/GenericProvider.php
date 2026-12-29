<?php

namespace SocialLogin\Engine;

use SocialLogin\Contracts\AuthorizationUrlBuilder;
use SocialLogin\Contracts\ClaimsValidator;
use SocialLogin\Contracts\ProfileFetcher;
use SocialLogin\Contracts\ProfileMapper;
use SocialLogin\Contracts\Provider;
use SocialLogin\Contracts\TokenExchanger;
use SocialLogin\Data\ProviderCapabilities;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Data\SocialProfile;
use SocialLogin\Data\SocialTokens;
use SocialLogin\Support\DotPath;

/**
 * The only driver in the package. Everything a provider does differently is
 * read out of its JSON entry, so a new provider needs no class.
 */
final class GenericProvider implements Provider
{
    public function __construct(
        private readonly ProviderConfig $config,
        private readonly AuthorizationUrlBuilder $urls,
        private readonly TokenExchanger $tokens,
        private readonly ProfileFetcher $profiles,
        private readonly ClaimsValidator $claims,
        private readonly ProfileMapper $mapper,
    ) {
    }

    public function key(): string
    {
        return $this->config->key();
    }

    public function config(): ProviderConfig
    {
        return $this->config;
    }

    public function callbackUrl(): string
    {
        return (string) $this->config->redirectUri();
    }

    public function authorizeUrl(string $state, ?string $verifier = null): string
    {
        $challenge = $this->config->usesPkce() && $verifier !== null ? Pkce::challenge($verifier) : null;

        return $this->urls->build($this->config, $state, $challenge);
    }

    public function exchange(string $code, ?string $verifier = null, ?string $redirectUri = null): SocialTokens
    {
        return $this->tokens->exchange($this->config, $code, $verifier, $redirectUri);
    }

    public function profile(SocialTokens $tokens, array $extra = []): SocialProfile
    {
        $payload = $this->profiles->fetch($this->config, $tokens);
        $claims = $this->verifiedClaims($tokens, $extra);

        $extra = array_merge($this->extraUserParams($extra), $extra);
        $extra = array_merge($extra, $this->fillGaps($payload, $tokens, $extra));

        return $this->mapper->map($this->config, $payload, $claims, $extra);
    }

    public function refresh(string $refreshToken): SocialTokens
    {
        return $this->tokens->refresh($this->config, $refreshToken);
    }

    public function capabilities(): ProviderCapabilities
    {
        return ProviderCapabilities::fromConfig($this->config);
    }

    /** @return array<string, mixed> */
    private function verifiedClaims(SocialTokens $tokens, array $extra): array
    {
        if ($tokens->idToken === null || ! $this->config->trustsIdToken()) {
            return [];
        }

        return $this->claims->validate($tokens->idToken, $this->config, $extra['nonce'] ?? null);
    }

    /**
     * Providers that hide the email or the phone behind a second call get it
     * here, so the mapper stays a pure mapping step.
     *
     * @return array<string, mixed>
     */
    private function fillGaps(array $payload, SocialTokens $tokens, array $extra): array
    {
        $found = [];

        $fallback = $this->config->emailFallback();

        if ($fallback !== null && $this->emailFrom($payload) === null) {
            $found['email'] = $this->pickEmail($this->profiles->fetchJson($this->config, $tokens, (string) $fallback['url']), $fallback);
        }

        $phone = $this->config->phoneConfig();

        if ($phone !== null && isset($phone['url']) && DotPath::string($payload, $phone['field'] ?? null) === null) {
            $graph = $this->profiles->fetchJson($this->config, $tokens, (string) $phone['url']);
            $found['phone'] = DotPath::string($graph, $phone['field'] ?? null);
        }

        return array_filter($found, fn ($value) => $value !== null);
    }

    private function emailFrom(array $payload): ?string
    {
        $map = $this->config->map();

        return DotPath::string($payload, $map['email'] ?? null)
            ?? DotPath::string($payload, $map['email_fallback_field'] ?? null);
    }

    /**
     * GitHub answers a list of addresses. The primary verified one wins, then
     * any verified one. An unverified address is never used.
     */
    private function pickEmail(array $emails, array $fallback): ?string
    {
        $pick = (array) ($fallback['pick'] ?? []);
        $rows = array_values(array_filter($emails, 'is_array'));

        foreach ($rows as $row) {
            $matches = true;

            foreach ($pick as $field => $expected) {
                $matches = $matches && (bool) ($row[$field] ?? false) === (bool) $expected;
            }

            if ($matches && ($row['email'] ?? null) !== null) {
                return (string) $row['email'];
            }
        }

        foreach ($rows as $row) {
            if (($row['verified'] ?? false) === true && isset($row['email'])) {
                return (string) $row['email'];
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function extraUserParams(array $extra): array
    {
        $settings = $this->config->extraUserParams();

        if ($settings === null || ! isset($extra[(string) ($settings['source'] ?? 'user')])) {
            return [];
        }

        $raw = $extra[(string) $settings['source']];

        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        if (! is_array($raw)) {
            return [];
        }

        $mapped = [];

        foreach ((array) ($settings['map'] ?? []) as $profileField => $payloadPath) {
            $mapped[$profileField] = DotPath::string($raw, $payloadPath);
        }

        return array_filter($mapped, fn ($value) => $value !== null);
    }
}
