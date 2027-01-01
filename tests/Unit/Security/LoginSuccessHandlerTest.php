<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Security\LoginSuccessHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

final class LoginSuccessHandlerTest extends TestCase
{
    public function testAdminWithoutTargetIsRedirectedToLocalizedOrchestrator(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::once())
            ->method('generate')
            ->with('orchestrator_home', ['_locale' => 'fr'])
            ->willReturn('/fr/orchestrator');

        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $this->requestWithTarget(null),
            $this->tokenWithRoles(['ROLE_USER', 'ROLE_ADMIN'])
        );

        self::assertSame('/fr/orchestrator', $response->getTargetUrl());
    }

    public function testNonAdminWithoutTargetIsRedirectedToLocalizedCatalogue(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::once())
            ->method('generate')
            ->with('catalogue', ['_locale' => 'fr'])
            ->willReturn('/fr/catalogue');

        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $this->requestWithTarget(null),
            $this->tokenWithRoles(['ROLE_USER', 'ROLE_EDITOR'])
        );

        self::assertSame('/fr/catalogue', $response->getTargetUrl());
    }

    public function testRequestLocaleIsUsedForDefaultRedirect(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::once())
            ->method('generate')
            ->with('catalogue', ['_locale' => 'de'])
            ->willReturn('/de/catalogue');

        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $this->requestWithTarget(null, 'de'),
            $this->tokenWithRoles(['ROLE_USER'])
        );

        self::assertSame('/de/catalogue', $response->getTargetUrl());
    }

    public function testSafeLocalTargetIsPreserved(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::never())->method('generate');

        $request = $this->requestWithTarget('/fr/catalogue?filter=recent');
        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $request,
            $this->tokenWithRoles(['ROLE_USER'])
        );

        self::assertSame('/fr/catalogue?filter=recent', $response->getTargetUrl());
        self::assertFalse($request->getSession()->has('_security.main.target_path'));
    }

    public function testExternalTargetIsRejectedAndRoleDefaultUsed(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::once())
            ->method('generate')
            ->with('catalogue', ['_locale' => 'fr'])
            ->willReturn('/fr/catalogue');

        $request = $this->requestWithTarget('https://attacker.example/steal');
        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $request,
            $this->tokenWithRoles(['ROLE_USER'])
        );

        self::assertSame('/fr/catalogue', $response->getTargetUrl());
        self::assertFalse($request->getSession()->has('_security.main.target_path'));
    }

    public function testProtocolRelativeTargetIsRejected(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::once())
            ->method('generate')
            ->with('catalogue', ['_locale' => 'fr'])
            ->willReturn('/fr/catalogue');

        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $this->requestWithTarget('//attacker.example/path'),
            $this->tokenWithRoles(['ROLE_USER'])
        );

        self::assertSame('/fr/catalogue', $response->getTargetUrl());
    }

    /** @param list<string> $roles */
    private function tokenWithRoles(array $roles): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getRoleNames')->willReturn($roles);

        return $token;
    }

    private function requestWithTarget(?string $target, string $locale = 'fr'): Request
    {
        $request = Request::create(sprintf('https://localhost/%s/login', $locale));
        $request->setLocale($locale);
        $request->attributes->set('_locale', $locale);

        $session = new Session(new MockArraySessionStorage());
        $session->start();

        if ($target !== null) {
            $session->set('_security.main.target_path', $target);
        }

        $request->setSession($session);

        return $request;
    }
}
