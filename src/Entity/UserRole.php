<?php

declare(strict_types=1);

namespace App\\Entity;

use Doctrine\\ORM\\Mapping as ORM;

#[ORM\\Entity]
#[ORM\\Table(name: 'user_roles')]
#[ORM\\UniqueConstraint(name: 'uniq_user_role', columns: ['user_id', 'role_id'])]
class UserRole
{
    #[ORM\\Id]
    #[ORM\\GeneratedValue]
    #[ORM\\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\\ManyToOne(targetEntity: User::class, inversedBy: 'userRoles')]
    #[ORM\\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\\ManyToOne(targetEntity: Role::class)]
    #[ORM\\JoinColumn(name: 'role_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Role $role;

    #[ORM\\Column(type: 'datetime_immutable')]
    private \\DateTimeImmutable $assignedAt;

    public function __construct(User $user, Role $role)
    {
        $this->user = $user;
        $this->role = $role;
        $this->assignedAt = new \\DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function getRole(): Role { return $this->role; }
    public function getAssignedAt(): \\DateTimeImmutable { return $this->assignedAt; }
}
