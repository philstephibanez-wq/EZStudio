<?php

declare(strict_types=1);

namespace App\\Entity;

use Doctrine\\ORM\\Mapping as ORM;

#[ORM\\Entity]
#[ORM\\Table(name: 'user_source_identities')]
#[ORM\\UniqueConstraint(name: 'uniq_user_source_identity', columns: ['source_system', 'source_user_id'])]
class UserSourceIdentity
{
    #[ORM\\Id]
    #[ORM\\GeneratedValue]
    #[ORM\\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\\ManyToOne(targetEntity: User::class)]
    #[ORM\\JoinColumn(name: 'user_id', nullable: false, onDelete: 'RESTRICT')]
    private User $user;

    #[ORM\\Column(name: 'source_system', length: 64)]
    private string $sourceSystem;

    #[ORM\\Column(name: 'source_user_id', length: 190)]
    private string $sourceUserId;

    #[ORM\\Column(name: 'source_email', length: 190, nullable: true)]
    private ?string $sourceEmail;

    #[ORM\\Column(length: 24)]
    private string $status = 'pending_review';

    #[ORM\\Column(name: 'source_snapshot', type: 'json', nullable: true)]
    private ?array $sourceSnapshot = null;

    #[ORM\\Column(name: 'created_at', type: 'datetime_immutable')]
    private \\DateTimeImmutable $createdAt;

    public function __construct(User $user, string $sourceSystem, string $sourceUserId, ?string $sourceEmail = null)
    {
        $this->user = $user;
        $this->sourceSystem = trim($sourceSystem);
        $this->sourceUserId = trim($sourceUserId);
        $this->sourceEmail = $sourceEmail === null ? null : User::normalizeEmail($sourceEmail);
        $this->createdAt = new \\DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function getSourceSystem(): string { return $this->sourceSystem; }
    public function getSourceUserId(): string { return $this->sourceUserId; }
    public function getStatus(): string { return $this->status; }
}
