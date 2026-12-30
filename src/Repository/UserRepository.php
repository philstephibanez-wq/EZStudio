<?php
declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

final class UserRepository extends ServiceEntityRepository implements UserProviderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $normalized = mb_strtolower(trim($identifier));
        $user = $this->createQueryBuilder('u')
            ->andWhere('LOWER(u.email) = :identifier OR LOWER(u.username) = :identifier')
            ->setParameter('identifier', $normalized)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$user instanceof User) {
            throw new \Symfony\Component\Security\Core\Exception\UserNotFoundException();
        }

        return $user;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Unsupported user class "%s".', $user::class));
        }

        $refreshed = $this->find($user->getId());
        if (!$refreshed instanceof User) {
            throw new \Symfony\Component\Security\Core\Exception\UserNotFoundException();
        }

        return $refreshed;
    }

    public function supportsClass(string $class): bool
    {
        return is_a($class, User::class, true);
    }

    public function findOneByEmailOrUsername(string $identifier): ?User
    {
        $normalized = mb_strtolower(trim($identifier));
        $user = $this->createQueryBuilder('u')
            ->andWhere('LOWER(u.email) = :identifier OR LOWER(u.username) = :identifier')
            ->setParameter('identifier', $normalized)
            ->getQuery()
            ->getOneOrNullResult();

        return $user instanceof User ? $user : null;
    }

    public function hasAnyAdministrator(): bool
    {
        $count = (int) $this->getEntityManager()->getConnection()->fetchOne(
            "SELECT COUNT(*) FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id WHERE r.code = 'ROLE_ADMIN'"
        );

        return $count > 0;
    }
}
