<?php
declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Role;
use PHPUnit\Framework\TestCase;

final class RoleTest extends TestCase
{
    public function testRoleCodeIsTrimmedAndUppercased(): void
    {
        $role = new Role(' role_editor ', 'Editor');

        self::assertSame('ROLE_EDITOR', $role->getCode());
    }

    public function testRoleLabelCanBeRenamed(): void
    {
        $role = new Role('ROLE_EDITOR', 'Editor');
        $role->rename('  Content editor  ');

        self::assertSame('Content editor', $role->getLabel());
    }
}
