<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Shared\LocaleCatalog;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

final class LanguageSwitcherTest extends KernelTestCase
{
    public function testSwitcherContainsEveryLocaleFlagAndLocalizedRoute(): void
    {
        $html = $this->renderTemplate(
            'shared/_language_switcher.html.twig',
            'de',
            'catalogue',
            '/de/catalogue'
        );

        self::assertSame(24, substr_count($html, '<a class="language-menu__option'));
        self::assertSame(25, substr_count($html, '<img class="language-menu__flag"'));
        foreach (LocaleCatalog::all() as $locale => $label) {
            self::assertStringContainsString(sprintf('href="/%s/catalogue"', $locale), $html, $locale);
            self::assertStringContainsString($label['autonym'], $html, $locale);
            self::assertStringContainsString(sprintf('shared/flags/eu/%s.svg', $locale), $html, $locale);
        }
        self::assertStringContainsString('lang="de"', $html);
    }

    public function testLoginFormTranslationAndHeaderKeepTheRequestLocale(): void
    {
        $html = $this->renderTemplate(
            'auth/login.html.twig',
            'el',
            'app_login',
            '/el/login',
            [
                'is_first_admin' => false,
                'error' => null,
                'last_username' => '',
            ]
        );

        self::assertStringContainsString('<html lang="el">', $html);
        self::assertStringContainsString('action="/el/login"', $html);
        self::assertSame(1, substr_count($html, '<header class="public-header">'));
        self::assertStringContainsString('shared/flags/eu/el.svg', $html);
        self::assertStringContainsString('Σύνδεση', $html);
    }

    public function testDraftHomeTranslationUsesDraftCatalog(): void
    {
        $html = $this->renderTemplate('home/index.html.twig', 'de', 'home', '/de/');

        self::assertStringContainsString('<html lang="de">', $html);
        self::assertSame(1, substr_count($html, '<header class="public-header">'));
        self::assertStringContainsString('Deine Songs<br>werden lebendig.', $html);
        self::assertStringContainsString('shared/flags/eu/de.svg', $html);
    }

    public function testCompleteFrenchHomeUsesFrenchCatalog(): void
    {
        $html = $this->renderTemplate('home/index.html.twig', 'fr', 'home', '/fr/');

        self::assertStringContainsString('Vos chansons<br>prennent vie.', $html);
        self::assertSame(1, substr_count($html, '<header class="public-header">'));
        self::assertStringContainsString('shared/flags/eu/fr.svg', $html);
    }

    public function testFirstAdminPageHasSharedHeader(): void
    {
        $html = $this->renderTemplate(
            'auth/login.html.twig',
            'fi',
            'app_first_admin_setup',
            '/fi/first-admin',
            [
                'is_first_admin' => true,
                'error' => null,
                'last_username' => '',
            ]
        );

        self::assertSame(1, substr_count($html, '<header class="public-header">'));
        self::assertStringContainsString('action="/fi/first-admin"', $html);
        self::assertStringContainsString('shared/flags/eu/fi.svg', $html);
        self::assertStringContainsString('Luo ylläpitäjätili', $html);
    }

    public function testCatalogueUsesOnlyTheSharedHeader(): void
    {
        $html = $this->renderTemplate(
            'ezscore/catalogue.html.twig',
            'en',
            'catalogue',
            '/en/catalogue',
            ['songs' => []]
        );

        self::assertSame(1, substr_count($html, '<header class="public-header">'));
        self::assertStringNotContainsString('<header class="app-header">', $html);
        self::assertStringContainsString('<h1>Music catalogue</h1>', $html);
    }

    public function testLaboratoryUsesOnlyTheSharedHeader(): void
    {
        $html = $this->renderTemplate(
            'laboratory/index.html.twig',
            'en',
            'laboratory_home',
            '/en/laboratory',
            ['songs' => []]
        );

        self::assertSame(1, substr_count($html, '<header class="public-header">'));
        self::assertStringNotContainsString('<header class="app-header">', $html);
    }

    public function testOrchestratorUsesNativeFrenchFallbackForDraftLocale(): void
    {
        $html = $this->renderTemplate(
            'orchestrator/index.html.twig',
            'es',
            'orchestrator_home',
            '/es/orchestrator'
        );

        self::assertStringContainsString('<h1>Infrastructure</h1>', $html);
        self::assertStringContainsString('Vue d’ensemble des environnements et de leur configuration déclarée.', $html);
        self::assertStringContainsString('<h2>Environnements</h2>', $html);
    }

    public function testReferenceOrchestratorUsesFrenchCatalog(): void
    {
        $html = $this->renderTemplate(
            'orchestrator/index.html.twig',
            'fr',
            'orchestrator_home',
            '/fr/orchestrator'
        );

        self::assertStringContainsString('<h1>Infrastructure</h1>', $html);
        self::assertStringContainsString('Vue d’ensemble des environnements et de leur configuration déclarée.', $html);
    }

    public function testCatalogueUsesNativeFrenchFallbackForDraftLocale(): void
    {
        $html = $this->renderTemplate(
            'ezscore/catalogue.html.twig',
            'es',
            'catalogue',
            '/es/catalogue',
            ['songs' => []]
        );

        self::assertStringContainsString('<h1>Catalogue musical</h1>', $html);
        self::assertStringContainsString('Aucun morceau n’est encore présent dans cette démonstration.', $html);
    }

    /** @param array<string, bool|string|array|null> $parameters */
    private function renderTemplate(
        string $template,
        string $locale,
        string $route,
        string $path,
        array $parameters = []
    ): string {
        self::bootKernel();
        $container = static::getContainer();

        $request = Request::create($path);
        $request->setLocale($locale);
        $request->attributes->set('_route', $route);
        $request->attributes->set('_route_params', ['_locale' => $locale]);

        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request->setSession($session);

        $requestStack = $container->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $requestStack);
        $router = $container->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $translator = $container->get('translator');
        self::assertInstanceOf(LocaleAwareInterface::class, $translator);

        $requestStack->push($request);
        $router->getContext()->fromRequest($request);
        $translator->setLocale($locale);

        try {
            return $twig->render($template, $parameters);
        } finally {
            $translator->setLocale(LocaleCatalog::DEFAULT_LOCALE);
            $requestStack->pop();
        }
    }
}
