<?php
declare(strict_types=1);

namespace App\Tests\Unit\Repository;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

final class UserRepositoryContractTest extends TestCase
{
    public function testRepositoryImplementsUserProviderContract(): void
    {
        self::assertInstanceOf(UserProviderInterface::class, $this->repository());
    }

    public function testSupportsUserAndUserSubclassesButRejectsOtherClasses(): void
    {
        $repository = $this->repository();

        self::assertTrue($repository->supportsClass(User::class));
        self::assertTrue($repository->supportsClass(ExtendedUser::class));
        self::assertFalse($repository->supportsClass(\stdClass::class));
    }

    public function testLoadUserByIdentifierNormalizesIdentifierAndReturnsUser(): void
    {
        $user = new User('steve@example.com', 'steve');
        $repository = $this->repositoryWithQueryResult($user, 'steve@example.com');

        self::assertSame($user, $repository->loadUserByIdentifier('  STEVE@EXAMPLE.COM  '));
    }

    public function testLoadUserByIdentifierThrowsWhenNoUserMatches(): void
    {
        $repository = $this->repositoryWithQueryResult(null, 'missing@example.com');

        $this->expectException(UserNotFoundException::class);
        $repository->loadUserByIdentifier('missing@example.com');
    }

    public function testRefreshUserReturnsTheManagedUser(): void
    {
        $user = new User('steve@example.com', 'steve');
        $entityManager = $this->entityManager(null, true);
        $entityManager->expects(self::once())
            ->method('find')
            ->with(User::class, $user->getId())
            ->willReturn($user);

        self::assertSame($user, $this->repository($entityManager)->refreshUser($user));
    }

    public function testRefreshUserRejectsUnsupportedUserImplementation(): void
    {
        $this->expectException(UnsupportedUserException::class);
        $this->repository()->refreshUser($this->foreignUser());
    }

    public function testRefreshUserThrowsWhenUserNoLongerExists(): void
    {
        $user = new User('steve@example.com', 'steve');
        $entityManager = $this->entityManager(null, true);
        $entityManager->expects(self::once())
            ->method('find')
            ->with(User::class, $user->getId())
            ->willReturn(null);

        $this->expectException(UserNotFoundException::class);
        $this->repository($entityManager)->refreshUser($user);
    }

    public function testFindOneByEmailOrUsernameReturnsMatchingUser(): void
    {
        $user = new User('steve@example.com', 'steve');
        $repository = $this->repositoryWithQueryResult($user, 'steve');

        self::assertSame($user, $repository->findOneByEmailOrUsername(' STEVE '));
    }

    public function testFindOneByEmailOrUsernameReturnsNullWhenNoUserMatches(): void
    {
        $repository = $this->repositoryWithQueryResult(null, 'unknown');

        self::assertNull($repository->findOneByEmailOrUsername('unknown'));
    }

    private function repositoryWithQueryResult(?User $result, string $expectedIdentifier): UserRepository
    {
        $query = $this->createMock(Query::class);
        $query->expects(self::once())
            ->method('getOneOrNullResult')
            ->willReturn($result);

        $builder = $this->createMock(QueryBuilder::class);
        $builder->expects(self::once())->method('select')->with('u')->willReturnSelf();
        $builder->expects(self::once())->method('from')->with(User::class, 'u')->willReturnSelf();
        $builder->expects(self::once())
            ->method('andWhere')
            ->with('LOWER(u.email) = :identifier OR LOWER(u.username) = :identifier')
            ->willReturnSelf();
        $builder->expects(self::once())
            ->method('setParameter')
            ->with('identifier', $expectedIdentifier)
            ->willReturnSelf();
        $builder->expects(self::once())->method('getQuery')->willReturn($query);

        return $this->repository($this->entityManager($builder));
    }

    private function repository(?EntityManagerInterface $entityManager = null): UserRepository
    {
        $entityManager ??= $this->entityManager();

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')
            ->willReturn($entityManager);

        return new UserRepository($registry);
    }

    private function entityManager(
        ?QueryBuilder $builder = null,
        bool $expectFind = false
    ): EntityManagerInterface {
        $entityManager = $builder === null && !$expectFind
            ? $this->createStub(EntityManagerInterface::class)
            : $this->createMock(EntityManagerInterface::class);

        $entityManager->method('getClassMetadata')
            ->willReturn(new ClassMetadata(User::class));

        if ($builder !== null) {
            $entityManager->expects(self::once())
                ->method('createQueryBuilder')
                ->willReturn($builder);
        }

        return $entityManager;
    }

    private function foreignUser(): UserInterface
    {
        return new class implements UserInterface {
            public function getRoles(): array { return ['ROLE_USER']; }
            public function eraseCredentials(): void {}
            public function getUserIdentifier(): string { return 'external@example.com'; }
        };
    }
}

class ExtendedUser extends User
{
}
