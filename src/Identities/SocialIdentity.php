<?php

namespace SocialLogin\Identities;

use Illuminate\Database\Eloquent\Model;

class SocialIdentity extends Model
{
    protected $table = 'social_identities';

    protected $guarded = [];

    protected $casts = [
        'tokens' => 'array',
        'linked_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];
}
