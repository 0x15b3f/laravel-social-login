<?php

namespace SocialLogin\Data;

/**
 * One provider entry out of the JSON file, already merged with the package
 * defaults and with its ${ENV} placeholders resolved.
 */
final class ProviderConfig
{
    public function __construct(
        private readonly string $key,
        private readonly array $values,
    ) {
    }

    public function key(): string
    {
        return $this->key;
    }

    public function values(): array
    {
        return $this->values;
    }

    public function enabled(): bool
    {
        return (bool) ($this->values['enabled'] ?? false);
    }

    public function label(): string
    {
        return (string) ($this->values['label'] ?? ucfirst($this->key));
    }

    public function clientId(): ?string
    {
        return $this->string('client_id');
    }

    /** Null is legitimate here: public PKCE clients have no secret. */
    public function clientSecret(): ?string
    {
        return $this->string('client_secret');
    }

    public function redirectUri(): ?string
    {
        return $this->string('redirect_uri');
    }

    public function scopes(): array
    {
        return array_values(array_filter((array) ($this->values['scopes'] ?? []), 'is_string'));
    }

    public function endpoint(string $name): ?string
    {
        return $this->string($name);
    }

    public function responseMode(): string
    {
        return $this->string('response_mode') ?? 'query';
    }

    public function tokenAuth(): string
    {
        return $this->string('token_auth') ?? 'client_secret_post';
    }

    public function usesPkce(): bool
    {
        return (bool) ($this->values['pkce'] ?? false);
    }

    public function mapFromIdToken(): bool
    {
        return (bool) ($this->values['map_from_id_token'] ?? false);
    }

    public function trustsIdToken(): bool
    {
        return (bool) ($this->values['trust_id_token'] ?? ($this->endpoint('jwks_uri') !== null));
    }

    public function map(): array
    {
        return (array) ($this->values['map'] ?? []);
    }

    public function authorizeParams(): array
    {
        return (array) ($this->values['authorize_params'] ?? []);
    }

    public function tokenParams(): array
    {
        return (array) ($this->values['token_params'] ?? []);
    }

    public function tokenHeaders(): array
    {
        return (array) ($this->values['token_headers'] ?? []);
    }

    public function userinfoHeaders(): array
    {
        return (array) ($this->values['userinfo']['headers'] ?? []);
    }

    public function emailFallback(): ?array
    {
        $fallback = $this->values['email_fallback'] ?? null;

        return is_array($fallback) && isset($fallback['url']) ? $fallback : null;
    }

    public function phoneConfig(): ?array
    {
        $phone = $this->values['phone'] ?? null;

        return is_array($phone) ? $phone : null;
    }

    public function supportsPhone(): bool
    {
        return $this->phoneConfig() !== null;
    }

    public function requires(): array
    {
        $require = $this->values['require'] ?? null;

        return is_array($require) ? array_values($require) : [];
    }

    public function clientSecretJwt(): ?array
    {
        $jwt = $this->values['client_secret_jwt'] ?? null;

        return is_array($jwt) ? $jwt : null;
    }

    public function extraUserParams(): ?array
    {
        $extra = $this->values['extra_user_params'] ?? null;

        return is_array($extra) ? $extra : null;
    }

    public function button(): ?array
    {
        $button = $this->values['button'] ?? null;

        return is_array($button) ? $button : null;
    }

    public function driver(): ?string
    {
        return $this->string('driver');
    }

    private function string(string $key): ?string
    {
        $value = $this->values[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        return trim($value) === '' ? null : $value;
    }
}
