<?php

namespace SocialLogin\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialLogin\Config\EnvInterpolator;

class EnvInterpolatorTest extends TestCase
{
    public function test_it_reads_the_environment(): void
    {
        putenv('SOCIAL_LOGIN_TEST_ID=abc123');

        $this->assertSame('abc123', (new EnvInterpolator())->resolve('${SOCIAL_LOGIN_TEST_ID}'));
    }

    public function test_it_uses_the_default_when_the_variable_is_empty(): void
    {
        putenv('SOCIAL_LOGIN_TEST_EMPTY=');

        $this->assertSame('https://gitlab.com', (new EnvInterpolator())->resolve('${SOCIAL_LOGIN_TEST_EMPTY:-https://gitlab.com}'));
    }

    public function test_it_walks_arrays(): void
    {
        putenv('SOCIAL_LOGIN_TEST_ID=abc123');

        $resolved = (new EnvInterpolator())->resolve(['a' => ['b' => '${SOCIAL_LOGIN_TEST_ID}']]);

        $this->assertSame('abc123', $resolved['a']['b']);
    }

    public function test_plain_strings_are_left_alone(): void
    {
        $this->assertSame('https://accounts.google.com', (new EnvInterpolator())->resolve('https://accounts.google.com'));
    }
}
