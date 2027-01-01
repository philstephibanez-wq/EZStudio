<?php

declare(strict_types=1);

namespace App\Tests\Unit\Config;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;
use Twig\Environment;

final class SignupFeatureFlagTest extends KernelTestCase
{
    public function testSignupIsDisabledByDefaultAndNoSignupRouteExists(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        self::assertFalse($container->getParameter('app.signup_enabled'));

        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $globals = $twig->getGlobals();
        self::assertArrayHasKey('ezstudio_signup_enabled', $globals);
        self::assertFalse($globals['ezstudio_signup_enabled']);

        $router = $container->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        foreach ($router->getRouteCollection() as $name => $route) {
            $haystack = strtolower((string) $name . ' ' . $route->getPath());
            self::assertStringNotContainsString('signup', $haystack, (string) $name);
            self::assertStringNotContainsString('register', $haystack, (string) $name);
        }
    }
}
