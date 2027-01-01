<?php

declare(strict_types=1);

namespace App\Shared;

final class LocaleCatalog
{
    public const DEFAULT_LOCALE = 'fr';
    public const FALLBACK_LOCALES = ['fr', 'en'];

    /** @var array<string, array{name: string, autonym: string}>|null */
    private static ?array $locales = null;

    /** @return array<string, array{name: string, autonym: string}> */
    public static function all(): array
    {
        if (self::$locales !== null) {
            return self::$locales;
        }

        $path = dirname(__DIR__, 2) . '/config/locales.json';
        $json = file_get_contents($path);
        if ($json === false) {
            throw new \RuntimeException(sprintf('Unable to read locale registry: %s', $path));
        }

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded) || $decoded === []) {
            throw new \RuntimeException('The locale registry must be a non-empty JSON object.');
        }

        $locales = [];
        foreach ($decoded as $code => $label) {
            if (!is_string($code) || preg_match('/^[a-z]{2}(?:-[a-z0-9]{2,8})?$/', $code) !== 1) {
                throw new \RuntimeException(sprintf('Invalid locale code in registry: %s', (string) $code));
            }
            if (!is_array($label)
                || !isset($label['name'], $label['autonym'])
                || !is_string($label['name'])
                || !is_string($label['autonym'])
                || trim($label['name']) === ''
                || trim($label['autonym']) === ''
            ) {
                throw new \RuntimeException(sprintf('Invalid locale label for: %s', $code));
            }

            $locales[$code] = [
                'name' => trim($label['name']),
                'autonym' => trim($label['autonym']),
            ];
        }

        foreach ([self::DEFAULT_LOCALE, ...self::FALLBACK_LOCALES] as $requiredLocale) {
            if (!isset($locales[$requiredLocale])) {
                throw new \RuntimeException(sprintf('Required locale is missing from registry: %s', $requiredLocale));
            }
        }

        self::$locales = $locales;

        return self::$locales;
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::all());
    }

    public static function has(string $locale): bool
    {
        return self::normalize($locale) !== null;
    }

    public static function normalize(string $locale): ?string
    {
        $normalized = strtolower(str_replace('_', '-', trim($locale)));
        $locales = self::all();

        return isset($locales[$normalized]) ? $normalized : null;
    }

    public static function regex(): string
    {
        return implode('|', array_map(
            static fn (string $code): string => preg_quote($code, '/'),
            self::codes()
        ));
    }
}
