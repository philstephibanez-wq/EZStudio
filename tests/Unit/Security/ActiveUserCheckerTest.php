<?php
declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Entity\User;
use App\Security\ActiveUserChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;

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

        $this->expectException(CustomUserMessageAccountStatusException::class);

        $checker->checkPreAuth($user);
    }

    public function testPostAuthenticationCheckDoesNotRejectActiveUser(): void
    {
        $checker = new ActiveUserChecker();
        $user = new User('steve@example.com', 'steve');

        $checker->checkPostAuth($user);
        self::assertTrue($user->isActive());
    }
}
