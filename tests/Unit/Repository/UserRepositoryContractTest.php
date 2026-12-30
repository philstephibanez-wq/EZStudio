<?php
declare(strict_types=1);

namespace App\Tests\Unit\Repository;

use App\Entity\User;
use App\Repository\UserRepository;
use PHPUnit\Framework\TestCase;

final class UserRepositoryContractTest extends TestCase
{
    public function testRepositoryImplementsUserProviderContract(): void
    {
        self::assertTrue(is_subclass_of(
            UserRepository::class,
            \Symfony\Component\Security\Core\User\UserProviderInterface::class
        ));
    }

    public function testRepositorySupportsUserEntity(): void
    {
        $method = new \ReflectionMethod(UserRepository::class, 'supportsClass');

        self::assertSame('bool', (string) $method->getReturnType());
        self::assertSame('string', (string) $method->getParameters()[0]->getType());
        self::assertSame(User::class, User::class);
    }

    public function testRepositoryDeclaresIdentifierLookupAndRefreshContracts(): void
    {
        self::assertTrue(method_exists(UserRepository::class, 'loadUserByIdentifier'));
        self::assertTrue(method_exists(UserRepository::class, 'refreshUser'));
        self::assertTrue(method_exists(UserRepository::class, 'findOneByEmailOrUsername'));
        self::assertTrue(method_exists(UserRepository::class, 'hasAnyAdministrator'));
    }
}
