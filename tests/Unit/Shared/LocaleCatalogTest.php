<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\LocaleCatalog;
use PHPUnit\Framework\TestCase;

final class LocaleCatalogTest extends TestCase
{
    public function testRegistryContainsTheTwentyFourOfficialEuLanguages(): void
    {
        $expected = [
            'bg', 'hr', 'cs', 'da', 'nl', 'en', 'et', 'fi',
            'fr', 'de', 'el', 'hu', 'ga', 'it', 'lv', 'lt',
            'mt', 'pl', 'pt', 'ro', 'sk', 'sl', 'es', 'sv',
        ];

        self::assertSame($expected, LocaleCatalog::codes());
        self::assertCount(24, LocaleCatalog::all());

        foreach (LocaleCatalog::all() as $code => $label) {
            self::assertNotSame('', $label['name'], $code);
            self::assertNotSame('', $label['autonym'], $code);
            self::assertTrue(LocaleCatalog::has($code), $code);
        }
    }

    public function testNormalizationAndRouteRegexUseTheSameRegistry(): void
    {
        self::assertSame('fr', LocaleCatalog::normalize(' FR '));
        self::assertNull(LocaleCatalog::normalize('xx'));
        self::assertFalse(LocaleCatalog::has('xx'));

        $pattern = '/^(?:' . LocaleCatalog::regex() . ')$/';
        foreach (LocaleCatalog::codes() as $locale) {
            self::assertSame(1, preg_match($pattern, $locale), $locale);
        }
        self::assertSame(0, preg_match($pattern, 'xx'));
    }

    public function testEveryLocaleHasALocalFlagAsset(): void
    {
        $directory = dirname(__DIR__, 3) . '/public/shared/flags/eu';

        foreach (LocaleCatalog::codes() as $locale) {
            self::assertFileExists($directory . '/' . $locale . '.svg', $locale);
        }
        self::assertFileExists($directory . '/LICENSE.txt');
    }
}
