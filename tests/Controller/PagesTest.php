<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Shared\LocaleCatalog;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\RouterInterface;

final class PagesTest extends WebTestCase
{
    public function testEveryApplicationRouteExceptRootAndApiContainsDynamicLocale(): void
    {
        static::createClient();

        $router = static::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        $routes = $router->getRouteCollection();
        $apiRouteNames = ['api_laboratory_jobs', 'api_orchestrator_queue'];

        foreach ([
            'app_login',
            'app_first_admin_setup',
            'app_logout',
            'home',
            'catalogue',
            'orchestrator_home',
            'laboratory_home',
        ] as $routeName) {
            self::assertNotNull($routes->get($routeName), sprintf('Missing route %s.', $routeName));
        }

        foreach ($routes as $routeName => $route) {
            if ($routeName === 'locale_entry'
                || in_array($routeName, $apiRouteNames, true)
                || str_starts_with((string) $routeName, '_')
            ) {
                continue;
            }

            self::assertStringStartsWith('/{_locale}/', $route->getPath(), (string) $routeName);
            self::assertSame(LocaleCatalog::regex(), $route->getRequirement('_locale'), (string) $routeName);
        }

        $entryRoute = $routes->get('locale_entry');
        self::assertNotNull($entryRoute);
        self::assertSame('/', $entryRoute->getPath());

        foreach ($apiRouteNames as $routeName) {
            $route = $routes->get($routeName);
            self::assertNotNull($route, sprintf('Missing route %s.', $routeName));
            self::assertStringStartsWith('/api/', $route->getPath(), $routeName);
            self::assertStringNotContainsString('{_locale}', $route->getPath(), $routeName);
        }

        foreach (['legacy_login', 'legacy_first_admin', 'legacy_catalogue', 'legacy_orchestrator', 'legacy_laboratory'] as $routeName) {
            self::assertNull($routes->get($routeName), sprintf('Legacy route %s must be removed.', $routeName));
        }

        foreach (LocaleCatalog::codes() as $locale) {
            self::assertSame(
                sprintf('/%s/catalogue', $locale),
                $router->generate('catalogue', ['_locale' => $locale])
            );
        }
    }

    public function testRootRedirectsToDefaultLocaleAndLegacyUrlsAreNotRouted(): void
    {
        $client = static::createClient();
        $defaultLocale = static::getContainer()->getParameter('app.default_locale');
        self::assertIsString($defaultLocale);

        $client->request('GET', '/');
        self::assertResponseRedirects(sprintf('/%s/', $defaultLocale));

        foreach (['/login', '/first-admin', '/catalogue', '/orchestrator', '/laboratory', '/xx/catalogue'] as $path) {
            $client->request('GET', $path);
            self::assertResponseStatusCodeSame(404, $path);
        }
    }

    public function testAnonymousLocalizedPagesRedirectToLoginInTheSameLocale(): void
    {
        $client = static::createClient();

        foreach (LocaleCatalog::codes() as $locale) {
            foreach (['catalogue', 'orchestrator', 'laboratory'] as $page) {
                $path = sprintf('/%s/%s', $locale, $page);
                $client->request('GET', $path);

                self::assertResponseStatusCodeSame(302, $path);
                $location = $client->getResponse()->headers->get('Location');
                self::assertNotNull($location, $path);
                self::assertStringEndsWith(sprintf('/%s/login', $locale), $location, $path);
            }
        }
    }

    public function testAnonymousApiRoutesRemainUnlocalizedAndProtected(): void
    {
        $client = static::createClient();
        $defaultLocale = static::getContainer()->getParameter('app.default_locale');
        self::assertIsString($defaultLocale);

        foreach (['/api/v1/orchestrator/queue', '/api/v1/laboratory/jobs'] as $path) {
            $client->request('GET', $path);

            self::assertResponseStatusCodeSame(302, $path);
            $location = $client->getResponse()->headers->get('Location');
            self::assertNotNull($location, $path);
            self::assertStringEndsWith(sprintf('/%s/login', $defaultLocale), $location, $path);
        }
    }
}
