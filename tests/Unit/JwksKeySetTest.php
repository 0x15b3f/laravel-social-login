<?php

namespace SocialLogin\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialLogin\Engine\JwksKeySet;

class JwksKeySetTest extends TestCase
{
    public function test_a_jwk_turns_into_the_matching_public_key(): void
    {
        $rsa = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        $details = openssl_pkey_get_details($rsa);

        $pem = JwksKeySet::rsaPem(
            JwksKeySet::base64UrlEncode($details['rsa']['n']),
            JwksKeySet::base64UrlEncode($details['rsa']['e']),
        );

        $public = openssl_pkey_get_details(openssl_pkey_get_public($pem));

        $this->assertSame($details['rsa']['n'], $public['rsa']['n']);
        $this->assertSame($details['rsa']['e'], $public['rsa']['e']);
    }

    public function test_base64url_round_trips(): void
    {
        $value = random_bytes(40);

        $this->assertSame($value, JwksKeySet::base64UrlDecode(JwksKeySet::base64UrlEncode($value)));
    }
}
