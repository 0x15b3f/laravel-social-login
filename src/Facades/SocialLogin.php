<?php

namespace SocialLogin\Facades;

use Illuminate\Support\Facades\Facade;
use SocialLogin\SocialLoginManager;

/**
 * @method static array providers()
 * @method static bool has(string $provider)
 * @method static \SocialLogin\Contracts\Provider provider(string $provider)
 * @method static array buttons()
 * @method static string redirectUrl(string $provider, ?string $intended = null)
 * @method static \SocialLogin\Data\SocialResult callback(string $provider, \Illuminate\Http\Request $request)
 * @method static \SocialLogin\Data\SocialProfile profile(string $provider, \Illuminate\Http\Request $request)
 * @method static \SocialLogin\Data\SocialTokens refresh(string $provider, string $refreshToken)
 * @method static \SocialLogin\Data\SocialResult loginOrRegister(string $provider, \Illuminate\Http\Request $request)
 *
 * @see \SocialLogin\SocialLoginManager
 */
class SocialLogin extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'social-login';
    }
}
