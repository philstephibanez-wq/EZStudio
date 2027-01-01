<?php
declare(strict_types=1);

namespace App\Entity;

use App\Shared\LocaleCatalog;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]
#[ORM\UniqueConstraint(name: 'uniq_users_username', columns: ['username'])]
#[ORM\Index(name: 'idx_users_active', columns: ['active'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 190)]
    private string $email;

    #[ORM\Column(length: 64)]
    private string $username;

    #[ORM\Column(name: 'display_name', length: 120)]
    private string $displayName;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $password = null;

    #[ORM\Column(type: 'boolean')]
    private bool $active = true;

    #[ORM\Column(name: 'google_sub', length: 255, nullable: true)]
    private ?string $googleSub = null;

    #[ORM\Column(name: 'avatar_url', length: 600, nullable: true)]
    private ?string $avatarUrl = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(length: 5, options: ['default' => LocaleCatalog::DEFAULT_LOCALE])]
    private string $locale = LocaleCatalog::DEFAULT_LOCALE;

    #[ORM\Column(name: 'email_verified_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $emailVerifiedAt = null;

    #[ORM\Column(name: 'activation_token_hash', length: 255, nullable: true)]
    private ?string $activationTokenHash = null;

    #[ORM\Column(name: 'activation_expires_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $activationExpiresAt = null;

    #[ORM\Column(name: 'activation_requested_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $activationRequestedAt = null;

    #[ORM\Column(name: 'notify_new_songs', type: 'boolean')]
    private bool $notifyNewSongs = true;

    /** @var Collection<int, UserRole> */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserRole::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $userRoles;

    public function __construct(string $email, string $displayName)
    {
        $this->email = self::normalizeEmail($email);
        $this->displayName = trim($displayName);

        // Username is an independent identifier. The email local-part provides
        // a safe initial value; callers may replace it with setUsername().
        $localPart = strstr($this->email, '@', true);
        $candidate = is_string($localPart) ? mb_strtolower($localPart) : '';
        $candidate = preg_replace('/[^a-z0-9._-]+/', '-', $candidate) ?? '';
        $candidate = trim($candidate, '._-');

        if (strlen($candidate) < 3) {
            $candidate = 'user-' . substr(hash('sha256', $this->email), 0, 12);
        }

        $this->username = self::normalizeUsername(substr($candidate, 0, 64));
        $this->createdAt = new \DateTimeImmutable();
        $this->userRoles = new ArrayCollection();
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function normalizeUsername(string $username): string
    {
        $normalized = mb_strtolower(trim($username));
        if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,63}$/', $normalized)) {
            throw new \InvalidArgumentException('Username must contain 3 to 64 valid characters.');
        }

        return $normalized;
    }

    public function getId(): ?int { return $this->id; }
    public function getUserIdentifier(): string { return $this->email; }
    public function getEmail(): string { return $this->email; }
    public function getUsername(): string { return $this->username; }
    public function getDisplayName(): string { return $this->displayName; }
    public function getPassword(): ?string { return $this->password; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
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
    public function setUsername(string $username): void { $this->username = self::normalizeUsername($username); }
    public function changeDisplayName(string $displayName): void { $this->displayName = trim($displayName); }
    public function setActive(bool $active): void { $this->active = $active; }

    public function setLocale(string $locale): void
    {
        $normalized = LocaleCatalog::normalize($locale);
        if ($normalized === null) {
            throw new \InvalidArgumentException('Unsupported locale.');
        }

        $this->locale = $normalized;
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
