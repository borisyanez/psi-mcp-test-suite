<?php

namespace App\Models;

use DateTime;
use JsonSerializable;

/**
 * Test Case: Namespaced Class
 *
 * When moved to App\Entities:
 * - Namespace declaration should update
 * - use statements should remain (they're absolute)
 * - References from other files should update
 */
class User implements JsonSerializable
{
    private int $id;
    private string $name;
    private string $email;
    private DateTime $createdAt;
    private ?DateTime $lastLogin = null;

    public function __construct(int $id, string $name, string $email)
    {
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
        $this->createdAt = new DateTime();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->createdAt;
    }

    public function recordLogin(): void
    {
        $this->lastLogin = new DateTime();
    }

    public function getLastLogin(): ?DateTime
    {
        return $this->lastLogin;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'last_login' => $this->lastLogin?->format('Y-m-d H:i:s')
        ];
    }
}
