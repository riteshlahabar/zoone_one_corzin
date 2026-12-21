<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Customer\Shell\SignIn\SameSiteUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The open-redirect guard behind "return to the page you were on". */
final class SameSiteUrlTest extends TestCase
{
    private const SITE = 'https://shop.test';

    #[DataProvider('ownUrls')]
    public function test_a_page_of_this_site_gives_its_path(string $url, string $path): void
    {
        $this->assertSame($path, SameSiteUrl::path($url, self::SITE));
    }

    /** @return list<array{string, string}> */
    public static function ownUrls(): array
    {
        return [
            ['https://shop.test', '/'],
            ['https://shop.test/', '/'],
            ['https://SHOP.test:443/i/5', '/i/5'],
            ['https://shop.test/c/food?min=10&subs[0]=4&q=a%20b', '/c/food?min=10&subs[0]=4&q=a%20b'],
            ['https://shop.test/search?q=https://evil.test', '/search?q=https://evil.test'],
            ['https://shop.test/i/5#reviews', '/i/5'],
        ];
    }

    #[DataProvider('hostileUrls')]
    public function test_anything_else_is_refused(string $url): void
    {
        $this->assertNull(SameSiteUrl::path($url, self::SITE));
    }

    /** @return list<array{string}> */
    public static function hostileUrls(): array
    {
        return array_map(fn (string $url): array => [$url], [
            '', '/', '/i/5', '//evil.test', '///evil.test', '/\\evil.test', '\\\\evil.test',
            'https://evil.test/', 'https://evil.test/https://shop.test/', 'https://evil.test?https://shop.test',
            'https://evil.test#https://shop.test/', 'http://shop.test/i/5', 'https://shop.test:8443/',
            'https://shop.test.evil.test/', 'https://evilshop.test/', 'https://shop.test@evil.test/',
            'https://shop.test:x@evil.test/', 'https://user@shop.test/', 'https://user:pw@shop.test/',
            'https://evil.test\\@shop.test/', 'https://shop.test\\.evil.test/', 'https://shop.test/\\evil.test',
            'https:shop.test/i/5', 'https:///shop.test/', 'https:/shop.test/',
            'javascript:alert(1)', 'JaVaScRiPt://shop.test/%0aalert(1)', 'data:text/html,x', 'ftp://shop.test/',
            'https://shop.test//evil.test', 'https://shop.test/%2f%2fevil.test', 'https://shop.test/%5cevil.test',
            'https://shop.test/i/../admin', 'https://shop.test/i/%2e%2e/admin', 'https://shop.test/c/..',
            "https://shop.test/\r\nLocation: https://evil.test", 'https://shop.test/%0d%0aLocation:x',
            " https://shop.test/", "java\tscript:alert(1)", "https://shop.test/\0", 'https://shop.test/i/5 x',
            'https://shop.test/'.str_repeat('a', 2000),
        ]);
    }
}
