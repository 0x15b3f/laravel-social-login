<?php

namespace SocialLogin\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialLogin\Support\DotPath;

class DotPathTest extends TestCase
{
    private array $payload = [
        'id' => 42,
        'email' => 'a@b.test',
        'email_verified' => 'true',
        'picture' => ['data' => ['url' => 'https://cdn/x.png']],
        'images' => [['url' => 'first'], ['url' => 'second']],
        'name' => '',
    ];

    public function test_it_reads_nested_keys(): void
    {
        $this->assertSame('https://cdn/x.png', DotPath::string($this->payload, 'picture.data.url'));
    }

    public function test_it_reads_list_indexes(): void
    {
        $this->assertSame('second', DotPath::string($this->payload, 'images.1.url'));
    }

    public function test_it_casts_facebook_style_booleans(): void
    {
        $this->assertTrue(DotPath::bool($this->payload, 'email_verified'));
    }

    public function test_empty_strings_and_missing_paths_are_null(): void
    {
        $this->assertNull(DotPath::string($this->payload, 'name'));
        $this->assertNull(DotPath::string($this->payload, 'nothing.here'));
    }
}
