<?php

namespace SocialLogin\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Engine\AppleClientSecret;
use SocialLogin\Engine\JwksKeySet;
use SocialLogin\Exceptions\MissingCredentialsException;

class AppleClientSecretTest extends TestCase
{
    private string $keyPath;

    protected function setUp(): void
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        openssl_pkey_export($key, $pem);

        $this->keyPath = tempnam(sys_get_temp_dir(), 'apple') . '.p8';
        file_put_contents($this->keyPath, $pem);
    }

    protected function tearDown(): void
    {
        @unlink($this->keyPath);
    }

    private function config(): ProviderConfig
    {
        return new ProviderConfig('apple', [
            'enabled' => true,
            'client_id' => 'com.example.web',
            'client_secret_jwt' => [
                'key_path' => $this->keyPath,
                'key_id' => 'KEY1234567',
                'team_id' => 'TEAM123456',
                'ttl' => 3600,
            ],
        ]);
    }

    public function test_it_builds_an_es256_jwt_with_apples_claims(): void
    {
        $secret = (new AppleClientSecret())->secret($this->config());
        [$header, $claims] = explode('.', $secret);

        $this->assertSame(
            ['alg' => 'ES256', 'kid' => 'KEY1234567', 'typ' => 'JWT'],
            json_decode(JwksKeySet::base64UrlDecode($header), true),
        );

        $claims = json_decode(JwksKeySet::base64UrlDecode($claims), true);
        $this->assertSame('TEAM123456', $claims['iss']);
        $this->assertSame('com.example.web', $claims['sub']);
        $this->assertSame('https://appleid.apple.com', $claims['aud']);
        $this->assertSame(3600, $claims['exp'] - $claims['iat']);
    }

    public function test_the_signature_is_64_raw_bytes_and_verifies(): void
    {
        $secret = (new AppleClientSecret())->secret($this->config());
        $parts = explode('.', $secret);
        $raw = JwksKeySet::base64UrlDecode($parts[2]);

        $this->assertSame(64, strlen($raw));

        $public = openssl_pkey_get_details(openssl_pkey_get_private((string) file_get_contents($this->keyPath)))['key'];

        $this->assertSame(1, openssl_verify($parts[0] . '.' . $parts[1], $this->toDer($raw), $public, OPENSSL_ALGO_SHA256));
    }

    public function test_it_reuses_the_secret_inside_one_request(): void
    {
        $provider = new AppleClientSecret();

        $this->assertSame($provider->secret($this->config()), $provider->secret($this->config()));
    }

    public function test_a_missing_key_file_is_reported(): void
    {
        $config = new ProviderConfig('apple', [
            'enabled' => true,
            'client_id' => 'com.example.web',
            'client_secret_jwt' => ['key_path' => '/nowhere/missing.p8', 'key_id' => 'k', 'team_id' => 't'],
        ]);

        $this->expectException(MissingCredentialsException::class);

        (new AppleClientSecret())->secret($config);
    }

    private function toDer(string $raw): string
    {
        $integer = function (string $bytes): string {
            $bytes = ltrim($bytes, "\x00") ?: "\x00";

            if (ord($bytes[0]) > 0x7f) {
                $bytes = "\x00" . $bytes;
            }

            return "\x02" . chr(strlen($bytes)) . $bytes;
        };

        $inner = $integer(substr($raw, 0, 32)) . $integer(substr($raw, 32));

        return "\x30" . chr(strlen($inner)) . $inner;
    }
}
