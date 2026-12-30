<?php
declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Entity\User;
use App\Security\ActiveUserChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserInterface;

final class ActiveUserCheckerTest extends TestCase
{
    public function testActiveUserPassesPreAuthenticationCheck(): void
    {
        $checker = new ActiveUserChecker();
        $user = new User('steve@example.com', 'steve');

        $checker->checkPreAuth($user);

        self::assertTrue($user->isActive());
    }

    public function testInactiveUserIsRejectedBeforeAuthentication(): void
    {
        $checker = new ActiveUserChecker();
        $user = new User('steve@example.com', 'steve');
        $user->setActive(false);

        try {
            $checker->checkPreAuth($user);
            self::fail('An inactive account must be rejected.');
        } catch (CustomUserMessageAccountStatusException $exception) {
            self::assertSame('Ce compte est désactivé.', $exception->getMessageKey());
        }
    }

    public function testNonApplicationUserIsNotRejectedByThisChecker(): void
    {
        $checker = new ActiveUserChecker();

        $checker->checkPreAuth($this->foreignUser());

        self::assertTrue(true);
    }

    public function testPostAuthenticationCheckAcceptsActiveUserAndNullToken(): void
    {
        $checker = new ActiveUserChecker();
        $user = new User('steve@example.com', 'steve');

        $checker->checkPostAuth($user);

        self::assertTrue($user->isActive());
    }

    public function testPostAuthenticationCheckDoesNotDuplicatePreAuthenticationPolicy(): void
    {
        $checker = new ActiveUserChecker();
        $user = new User('steve@example.com', 'steve');
        $user->setActive(false);
        $token = $this->createStub(TokenInterface::class);

        $checker->checkPostAuth($user, $token);

        self::assertFalse($user->isActive());
    }

    private function foreignUser(): UserInterface
    {
        return new class implements UserInterface {
            public function getRoles(): array { return ['ROLE_USER']; }
            public function eraseCredentials(): void {}
            public function getUserIdentifier(): string { return 'external@example.com'; }
            public function getPassword(): ?string { return null; }
        };
    }
}
