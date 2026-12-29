<?php

declare(strict_types=1);

namespace App\\Entity;

use Doctrine\\ORM\\Mapping as ORM;

#[ORM\\Entity]
#[ORM\\Table(name: 'roles')]
#[ORM\\UniqueConstraint(name: 'uniq_roles_code', columns: ['code'])]
class Role
{
    #[ORM\\Id]
    #[ORM\\GeneratedValue]
    #[ORM\\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\\Column(length: 64)]
    private string $code;

    #[ORM\\Column(length: 120)]
    private string $label;

    public function __construct(string $code, string $label)
    {
        $this->code = strtoupper(trim($code));
        $this->label = trim($label);
    }

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function getLabel(): string { return $this->label; }
    public function rename(string $label): void { $this->label = trim($label); }
}
