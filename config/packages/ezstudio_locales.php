<?php

declare(strict_types=1);

use App\Shared\LocaleCatalog;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->parameters()
        ->set('app.default_locale', LocaleCatalog::DEFAULT_LOCALE)
        ->set('app.supported_locales', LocaleCatalog::codes())
        ->set('app.supported_locales_regex', LocaleCatalog::regex())
        ->set('app.locale_labels', LocaleCatalog::all());

    $container->extension('framework', [
        'default_locale' => '%app.default_locale%',
        'enabled_locales' => '%app.supported_locales%',
    ]);

    $container->extension('twig', [
        'globals' => [
            'ezstudio_supported_locales' => '%app.supported_locales%',
            'ezstudio_locale_labels' => '%app.locale_labels%',
        ],
    ]);
};
