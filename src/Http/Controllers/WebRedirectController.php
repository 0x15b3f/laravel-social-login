<?php

namespace SocialLogin\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use SocialLogin\SocialLoginManager;

final class WebRedirectController
{
    public function __construct(
        private readonly SocialLoginManager $socialLogin,
        private readonly Redirector $redirects,
    ) {
    }

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $intended = $request->query('intended');

        return $this->redirects->away($this->socialLogin->redirectUrl($provider, is_string($intended) ? $intended : null));
    }
}
