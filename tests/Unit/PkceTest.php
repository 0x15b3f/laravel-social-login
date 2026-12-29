<?php

namespace SocialLogin\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialLogin\Engine\Pkce;

class PkceTest extends TestCase
{
    public function test_verifier_is_long_and_url_safe(): void
    {
        $pkce = Pkce::generate();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-_]{64}$/', $pkce->verifier);
        $this->assertSame('S256', $pkce->method);
    }

    public function test_challenge_matches_the_rfc_example(): void
    {
        $pkce = Pkce::fromVerifier('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk');

        $this->assertSame('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', $pkce->challenge);
    }

    public function test_two_verifiers_are_never_the_same(): void
    {
        $this->assertNotSame(Pkce::generate()->verifier, Pkce::generate()->verifier);
    }
}
