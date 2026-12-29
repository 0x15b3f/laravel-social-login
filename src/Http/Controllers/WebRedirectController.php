<?php

namespace SocialLogin\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use SocialLogin\SocialLoginManager;

final class WebRedirectController
{
    public function __construct(private readonly SocialLoginManager $socialLogin)
    {
    }

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $intended = $request->query('intended');

        return redirect()->away($this->socialLogin->redirectUrl($provider, is_string($intended) ? $intended : null));
    }
}
