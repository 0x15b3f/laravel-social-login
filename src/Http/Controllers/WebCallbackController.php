<?php

namespace SocialLogin\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use SocialLogin\Data\SocialResult;
use SocialLogin\SocialLoginManager;
use Throwable;

final class WebCallbackController
{
    public function __construct(
        private readonly SocialLoginManager $socialLogin,
        private readonly Redirector $redirects,
    ) {
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $settings = $this->socialLogin->settings()->routes();

        try {
            $result = $this->socialLogin->callback($provider, $request);
        } catch (Throwable $e) {
            return $this->redirects->to($settings['after_failure'])->with('social_login_error', [
                'provider' => $provider,
                'message' => $e->getMessage(),
            ]);
        }

        $target = $result->state?->intended ?: $settings['after_login'];

        return $this->redirects->to($target)->with('social_login', $result->profile->toArray());
    }
}
