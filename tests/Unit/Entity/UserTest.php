<?php
declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Role;
use App\Entity\User;
use App\Shared\LocaleCatalog;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testEmailIsNormalizedOnConstruction(): void
    {
        $user = new User('  STEVE@example.com ', 'steve');

        self::assertSame('steve@example.com', $user->getEmail());
    }

    public function testUsernameCanBeSetAndIsNormalizedIndependently(): void
    {
        $user = new User('steve@example.com', 'Steve Ibanez');
        $user->setUsername(' Steve.User ');

        self::assertSame('steve.user', $user->getUsername());
    }

    public function testInvalidUsernameIsRejected(): void
    {
        $user = new User('steve@example.com', 'Steve Ibanez');

        $this->expectException(\InvalidArgumentException::class);
        $user->setUsername('ab');
    }

    public function testDisplayNameIsTrimmedAndAllowsSpaces(): void
    {
        $user = new User('steve@example.com', '  Steve Ibanez  ');

        self::assertSame('Steve Ibanez', $user->getDisplayName());
    }

    public function testDisplayNameDoesNotDetermineUsername(): void
    {
        $user = new User('steve@example.com', 'Steve Ibanez');

        self::assertSame('steve', $user->getUsername());
        self::assertSame('Steve Ibanez', $user->getDisplayName());
    }

    public function testUserAlwaysHasRoleUserAndCanReceiveAdditionalRole(): void
    {
        $user = new User('steve@example.com', 'steve');
        $user->addRole(new Role('ROLE_EDITOR', 'Editor'));

        self::assertSame(['ROLE_USER', 'ROLE_EDITOR'], $user->getRoles());
    }

    public function testAddingSameRoleTwiceDoesNotDuplicateIt(): void
    {
        $user = new User('steve@example.com', 'steve');
        $role = new Role('ROLE_EDITOR', 'Editor');

        $user->addRole($role);
        $user->addRole($role);

        self::assertSame(['ROLE_USER', 'ROLE_EDITOR'], $user->getRoles());
    }

    public function testRoleCanBeRemoved(): void
    {
        $user = new User('steve@example.com', 'steve');
        $user->addRole(new Role('ROLE_EDITOR', 'Editor'));

        $user->removeRole('role_editor');

        self::assertSame(['ROLE_USER'], $user->getRoles());
    }

    public function testAccountStateCanBeChanged(): void
    {
        $user = new User('steve@example.com', 'steve');

        self::assertTrue($user->isActive());

        $user->setActive(false);

        self::assertFalse($user->isActive());
    }

    public function testLocaleOnlyAcceptsSupportedValues(): void
    {
        $user = new User('steve@example.com', 'steve');

        foreach (LocaleCatalog::codes() as $locale) {
            $user->setLocale($locale);
            self::assertSame($locale, $user->getLocale());
        }

        $user->setLocale(' FR ');
        self::assertSame('fr', $user->getLocale());

        $this->expectException(\InvalidArgumentException::class);
        $user->setLocale('xx');
    }

    public function testPasswordHashCanBeStoredAndCleared(): void
    {
        $user = new User('steve@example.com', 'steve');
        $user->setPasswordHash('$2y$test-hash');

        self::assertSame('$2y$test-hash', $user->getPassword());

        $user->setPasswordHash(null);

        self::assertNull($user->getPassword());
    }

    public function testNotificationPreferenceCanBeChanged(): void
    {
        $user = new User('steve@example.com', 'steve');
        $user->setNotifyNewSongs(false);

        self::assertFalse($user->getNotifyNewSongs());
    }
}
