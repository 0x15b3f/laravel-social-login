<?php

namespace SocialLogin\Data;

final class ProviderCapabilities
{
    public function __construct(
        public readonly bool $email = false,
        public readonly bool $phone = false,
        public readonly bool $refresh = true,
        public readonly bool $pkce = false,
        public readonly bool $idToken = false,
        public readonly bool $formPost = false,
    ) {
    }

    public static function fromConfig(ProviderConfig $config): self
    {
        return new self(
            email: $config->endpoint('userinfo_url') !== null || in_array('email', $config->scopes(), true),
            phone: $config->supportsPhone(),
            refresh: $config->endpoint('token_url') !== null,
            pkce: $config->usesPkce(),
            idToken: $config->endpoint('jwks_uri') !== null,
            formPost: $config->responseMode() === 'form_post',
        );
    }

    public function toArray(): array
    {
        return [
            'email' => $this->email,
            'phone' => $this->phone,
            'refresh' => $this->refresh,
            'pkce' => $this->pkce,
            'id_token' => $this->idToken,
            'form_post' => $this->formPost,
        ];
    }
}
