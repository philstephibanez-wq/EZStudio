<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->parameters()
        ->set('app.signup_enabled', false);

    $container->extension('twig', [
        'globals' => [
            'ezstudio_signup_enabled' => '%app.signup_enabled%',
        ],
    ]);
};
