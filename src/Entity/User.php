<?php

declare(strict_types=1);

namespace App\\Entity;

use Doctrine\\Common\\Collections\\ArrayCollection;
use Doctrine\\Common\\Collections\\Collection;
use Doctrine\\ORM\\Mapping as ORM;
use Symfony\\Component\\Security\\Core\\User\\UserInterface;
use Symfony\\Component\\Security\\Core\\User\\PasswordAuthenticatedUserInterface;

#[ORM\\Entity]
#[ORM\\Table(name: 'users')]
#[ORM\\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]
#[ORM\\Index(name: 'idx_users_active', columns: ['active'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\\Id]
    #[ORM\\GeneratedValue]
    #[ORM\\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\\Column(length: 190)]
    private string $email;

    #[ORM\\Column(name: 'display_name', length: 120)]
    private string $displayName;

    #[ORM\\Column(length: 255, nullable: true)]
    private ?string $password = null;

    #[ORM\\Column(type: 'boolean')]
    private bool $active = true;

    #[ORM\\Column(name: 'google_sub', length: 255, nullable: true)]
    private ?string $googleSub = null;

    #[ORM\\Column(name: 'avatar_url', length: 600, nullable: true)]
    private ?string $avatarUrl = null;

    #[ORM\\Column(name: 'created_at', type: 'datetime_immutable')]
    private \\DateTimeImmutable $createdAt;

    #[ORM\\Column(length: 5, options: ['default' => 'fr'])]
    private string $locale = 'fr';

    #[ORM\\Column(name: 'email_verified_at', type: 'datetime_immutable', nullable: true)]
    private ?\\DateTimeImmutable $emailVerifiedAt = null;

    #[ORM\\Column(name: 'activation_token_hash', length: 255, nullable: true)]
    private ?string $activationTokenHash = null;

    #[ORM\\Column(name: 'activation_expires_at', type: 'datetime_immutable', nullable: true)]
    private ?\\DateTimeImmutable $activationExpiresAt = null;

    #[ORM\\Column(name: 'activation_requested_at', type: 'datetime_immutable', nullable: true)]
    private ?\\DateTimeImmutable $activationRequestedAt = null;

    #[ORM\\Column(name: 'notify_new_songs', type: 'boolean')]
    private bool $notifyNewSongs = true;

    /** @var Collection<int, UserRole> */
    #[ORM\\OneToMany(mappedBy: 'user', targetEntity: UserRole::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $userRoles;

    public function __construct(string $email, string $displayName)
    {
        $this->email = self::normalizeEmail($email);
        $this->displayName = trim($displayName);
        $this->createdAt = new \\DateTimeImmutable();
        $this->userRoles = new ArrayCollection();
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function getId(): ?int { return $this->id; }
    public function getUserIdentifier(): string { return $this->email; }
    public function getEmail(): string { return $this->email; }
    public function getDisplayName(): string { return $this->displayName; }
    public function getPassword(): ?string { return $this->password; }
    public function getCreatedAt(): \\DateTimeImmutable { return $this->createdAt; }
    public function isActive(): bool { return $this->active; }
    public function getLocale(): string { return $this->locale; }
    public function getNotifyNewSongs(): bool { return $this->notifyNewSongs; }

    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];
        foreach ($this->userRoles as $userRole) {
            $roles[] = $userRole->getRole()->getCode();
        }
        return array_values(array_unique($roles));
    }

    public function eraseCredentials(): void {}

    public function setPasswordHash(?string $passwordHash): void { $this->password = $passwordHash; }
    public function changeEmail(string $email): void { $this->email = self::normalizeEmail($email); }
    public function changeDisplayName(string $displayName): void { $this->displayName = trim($displayName); }
    public function setActive(bool $active): void { $this->active = $active; }
    public function setLocale(string $locale): void
    {
        if (!in_array($locale, ['fr', 'en'], true)) {
            throw new \\InvalidArgumentException('Unsupported locale.');
        }
        $this->locale = $locale;
    }
    public function setNotifyNewSongs(bool $notify): void { $this->notifyNewSongs = $notify; }
    public function addRole(Role $role): void
    {
        foreach ($this->userRoles as $assignment) {
            if ($assignment->getRole()->getCode() === $role->getCode()) {
                return;
            }
        }
        $this->userRoles->add(new UserRole($this, $role));
    }
    public function removeRole(string $roleCode): void
    {
        foreach ($this->userRoles as $assignment) {
            if ($assignment->getRole()->getCode() === strtoupper(trim($roleCode))) {
                $this->userRoles->removeElement($assignment);
            }
        }
    }
}
