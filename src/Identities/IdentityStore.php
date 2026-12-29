<?php

namespace SocialLogin\Identities;

use Illuminate\Database\Eloquent\Model;
use SocialLogin\Config\Settings;
use SocialLogin\Data\SocialProfile;
use SocialLogin\Data\SocialResult;
use SocialLogin\Data\SocialTokens;

/**
 * Optional layer: keeps the link between a provider identity and the app's
 * user model. Off unless the JSON turns it on.
 */
final class IdentityStore
{
    public function __construct(private readonly Settings $settings)
    {
    }

    public function enabled(): bool
    {
        return (bool) $this->settings->identities()['enabled'];
    }

    public function link(SocialResult $result): SocialResult
    {
        $identity = SocialIdentity::query()
            ->where('provider', $result->profile->provider)
            ->where('provider_user_id', $result->profile->providerUserId)
            ->first();

        if ($identity !== null) {
            $identity->fill($this->attributes($result->profile, $result->tokens));
            $identity->last_login_at = now();
            $identity->save();

            $user = $identity->user_id === null ? null : $this->userModel()::find($identity->user_id);

            return new SocialResult($result->profile, $result->tokens, $result->state, false, $user);
        }

        $user = $this->resolveUser($result->profile);
        $identity = new SocialIdentity($this->attributes($result->profile, $result->tokens));
        $identity->user_id = $user?->getKey();
        $identity->linked_at = now();
        $identity->last_login_at = now();
        $identity->save();

        return new SocialResult($result->profile, $result->tokens, $result->state, true, $user);
    }

    private function resolveUser(SocialProfile $profile): ?Model
    {
        $users = $this->settings->identities()['users'];
        $model = $this->userModel();

        if ($profile->email !== null) {
            $existing = $model::query()->where('email', $profile->email)->first();

            if ($existing !== null) {
                return $users['link_by_email'] && $profile->emailVerified ? $existing : null;
            }
        }

        if (! ($users['create'] ?? true)) {
            return null;
        }

        $attributes = [];

        foreach ((array) ($users['fill'] ?? []) as $profileField => $column) {
            $value = $profile->{$profileField} ?? null;

            if ($value !== null) {
                $attributes[$column] = $value;
            }
        }

        return $model::query()->create($attributes);
    }

    private function userModel(): string
    {
        return (string) $this->settings->identities()['users']['model'];
    }

    private function attributes(SocialProfile $profile, SocialTokens $tokens): array
    {
        $attributes = [
            'provider' => $profile->provider,
            'provider_user_id' => $profile->providerUserId,
            'email' => $profile->email,
        ];

        if ($this->settings->identities()['store_tokens'] ?? false) {
            $attributes['tokens'] = $tokens->toArray();
        }

        return $attributes;
    }
}
