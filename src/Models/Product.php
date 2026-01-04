<?php

namespace App\Models;

use DateTime;
use InvalidArgumentException;

/**
 * Test Case: Namespaced Class with Sibling References
 *
 * When moved to App\Entities:
 * - Namespace should update
 * - If User stays in App\Models, a use statement should be added
 */
class Product
{
    private int $id;
    private string $name;
    private string $description;
    private float $price;
    private int $stock;
    private DateTime $createdAt;
    private ?User $createdBy = null;

    public function __construct(int $id, string $name, float $price)
    {
        if ($price < 0) {
            throw new InvalidArgumentException('Price cannot be negative');
        }

        $this->id = $id;
        $this->name = $name;
        $this->description = '';
        $this->price = $price;
        $this->stock = 0;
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

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function setPrice(float $price): void
    {
        if ($price < 0) {
            throw new InvalidArgumentException('Price cannot be negative');
        }
        $this->price = $price;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function addStock(int $quantity): void
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Quantity cannot be negative');
        }
        $this->stock += $quantity;
    }

    public function removeStock(int $quantity): void
    {
        if ($quantity > $this->stock) {
            throw new InvalidArgumentException('Not enough stock');
        }
        $this->stock -= $quantity;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->createdAt;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $user): void
    {
        $this->createdBy = $user;
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }
}
