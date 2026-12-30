<?php
declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Role;
use App\Entity\User;
use App\Entity\UserRole;
use PHPUnit\Framework\TestCase;

final class UserRoleTest extends TestCase
{
    public function testAssignmentLinksUserAndRoleAndSetsTimestamp(): void
    {
        $user = new User('steve@example.com', 'steve');
        $role = new Role('ROLE_READER', 'Reader');
        $before = new \DateTimeImmutable();

        $assignment = new UserRole($user, $role);

        self::assertSame($user, $assignment->getUser());
        self::assertSame($role, $assignment->getRole());
        self::assertGreaterThanOrEqual($before, $assignment->getAssignedAt());
    }
}
