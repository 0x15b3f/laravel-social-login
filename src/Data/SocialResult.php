<?php

namespace SocialLogin\Data;

use Illuminate\Database\Eloquent\Model;

final class SocialResult
{
    public function __construct(
        public readonly SocialProfile $profile,
        public readonly SocialTokens $tokens,
        public readonly ?StateValue $state = null,
        public readonly bool $isNewIdentity = false,
        public readonly ?Model $user = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'profile' => $this->profile->toArray(),
            'tokens' => $this->tokens->toArray(),
            'is_complete' => $this->profile->isComplete(),
            'missing' => $this->profile->missing,
            'user' => $this->user === null ? null : [
                'id' => $this->user->getKey(),
                'is_new' => $this->isNewIdentity,
            ],
        ];
    }
}
