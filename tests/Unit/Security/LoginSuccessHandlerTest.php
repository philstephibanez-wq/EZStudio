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
    public function testAdminWithoutTargetIsRedirectedToOrchestrator(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::once())
            ->method('generate')
            ->with('orchestrator_home')
            ->willReturn('/orchestrator');

        $token = $this->tokenWithRoles(['ROLE_USER', 'ROLE_ADMIN']);

        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $this->requestWithTarget(null),
            $token
        );

        self::assertSame('/orchestrator', $response->getTargetUrl());
    }

    public function testNonAdminWithoutTargetIsRedirectedToCatalogue(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::once())
            ->method('generate')
            ->with('catalogue')
            ->willReturn('/catalogue');

        $token = $this->tokenWithRoles(['ROLE_USER', 'ROLE_EDITOR']);

        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $this->requestWithTarget(null),
            $token
        );

        self::assertSame('/catalogue', $response->getTargetUrl());
    }

    public function testSafeLocalTargetIsPreserved(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::never())->method('generate');

        $request = $this->requestWithTarget('/catalogue?filter=recent');
        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $request,
            $this->tokenWithRoles(['ROLE_USER'])
        );

        self::assertSame('/catalogue?filter=recent', $response->getTargetUrl());
        self::assertFalse($request->getSession()->has('_security.main.target_path'));
    }

    public function testExternalTargetIsRejectedAndRoleDefaultUsed(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::once())
            ->method('generate')
            ->with('catalogue')
            ->willReturn('/catalogue');

        $request = $this->requestWithTarget('https://attacker.example/steal');
        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $request,
            $this->tokenWithRoles(['ROLE_USER'])
        );

        self::assertSame('/catalogue', $response->getTargetUrl());
        self::assertFalse($request->getSession()->has('_security.main.target_path'));
    }

    public function testProtocolRelativeTargetIsRejected(): void
    {
        $generator = $this->createMock(UrlGeneratorInterface::class);
        $generator->expects(self::once())
            ->method('generate')
            ->with('catalogue')
            ->willReturn('/catalogue');

        $response = (new LoginSuccessHandler($generator))->onAuthenticationSuccess(
            $this->requestWithTarget('//attacker.example/path'),
            $this->tokenWithRoles(['ROLE_USER'])
        );

        self::assertSame('/catalogue', $response->getTargetUrl());
    }

    /** @param list<string> $roles */
    private function tokenWithRoles(array $roles): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getRoleNames')->willReturn($roles);

        return $token;
    }

    private function requestWithTarget(?string $target): Request
    {
        $request = Request::create('https://localhost/login');
        $session = new Session(new MockArraySessionStorage());
        $session->start();

        if ($target !== null) {
            $session->set('_security.main.target_path', $target);
        }

        $request->setSession($session);

        return $request;
    }
}
