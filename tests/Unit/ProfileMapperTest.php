<?php

namespace SocialLogin\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Engine\DefaultProfileMapper;
use SocialLogin\Exceptions\ProfileMappingException;

class ProfileMapperTest extends TestCase
{
    private function github(): ProviderConfig
    {
        return new ProviderConfig('github', [
            'enabled' => true,
            'map' => ['id' => 'id', 'email' => 'email', 'name' => 'name', 'avatar' => 'avatar_url'],
            'require' => ['email'],
        ]);
    }

    public function test_it_maps_a_plain_payload(): void
    {
        $profile = (new DefaultProfileMapper())->map($this->github(), [
            'id' => 42,
            'email' => 'ismail@example.com',
            'name' => 'Ismail Mohamed',
            'avatar_url' => 'https://avatars/x.png',
        ]);

        $this->assertSame('github', $profile->provider);
        $this->assertSame('42', $profile->providerUserId);
        $this->assertSame('ismail@example.com', $profile->email);
        $this->assertSame('https://avatars/x.png', $profile->avatarUrl);
        $this->assertTrue($profile->isComplete());
    }

    public function test_an_email_picked_elsewhere_fills_the_gap(): void
    {
        $profile = (new DefaultProfileMapper())->map($this->github(), ['id' => 42], [], ['email' => 'picked@example.com']);

        $this->assertSame('picked@example.com', $profile->email);
        $this->assertTrue($profile->emailVerified === false);
    }

    public function test_microsoft_email_falls_back_to_preferred_username(): void
    {
        $config = new ProviderConfig('microsoft', [
            'enabled' => true,
            'map' => ['id' => 'sub', 'email' => 'email', 'email_fallback_field' => 'preferred_username'],
        ]);

        $profile = (new DefaultProfileMapper())->map($config, ['sub' => 'abc', 'preferred_username' => 'ismail@outlook.com']);

        $this->assertSame('ismail@outlook.com', $profile->email);
    }

    public function test_a_missing_required_field_is_reported_not_thrown(): void
    {
        $config = new ProviderConfig('microsoft', [
            'enabled' => true,
            'map' => ['id' => 'sub'],
            'require' => ['email', 'phone'],
            'phone' => ['field' => 'mobilePhone'],
        ]);

        $profile = (new DefaultProfileMapper())->map($config, ['sub' => 'abc']);

        $this->assertSame(['email', 'phone'], $profile->missing);
        $this->assertFalse($profile->isComplete());
    }

    public function test_phone_is_read_only_when_the_provider_has_one(): void
    {
        $config = new ProviderConfig('microsoft', [
            'enabled' => true,
            'map' => ['id' => 'sub'],
            'phone' => ['field' => 'mobilePhone', 'verified' => false],
        ]);

        $profile = (new DefaultProfileMapper())->map($config, ['sub' => 'abc', 'mobilePhone' => '+201000000000']);

        $this->assertSame('+201000000000', $profile->phone);
        $this->assertFalse($profile->phoneVerified);
    }

    public function test_google_never_returns_a_phone_even_when_the_payload_has_one(): void
    {
        $config = new ProviderConfig('google', [
            'enabled' => true,
            'map' => ['id' => 'sub'],
        ]);

        $profile = (new DefaultProfileMapper())->map($config, ['sub' => 'abc', 'phone' => '+201000000000']);

        $this->assertNull($profile->phone);
    }

    public function test_a_payload_without_an_id_is_refused(): void
    {
        $this->expectException(ProfileMappingException::class);

        (new DefaultProfileMapper())->map($this->github(), ['name' => 'no id here']);
    }

    public function test_the_json_shape_is_stable(): void
    {
        $profile = (new DefaultProfileMapper())->map($this->github(), ['id' => 1]);

        $this->assertSame([
            'provider', 'provider_user_id', 'name', 'first_name', 'last_name', 'nickname',
            'email', 'email_verified', 'avatar_url', 'phone', 'phone_verified', 'locale',
            'gender', 'birthdate', 'missing', 'raw', 'claims',
        ], array_keys($profile->toArray()));
    }
}
