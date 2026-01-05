<?php


namespace App\Entities;
/**
 * Test Case: Global Namespace Class with PHP Built-in References
 *
 * When moved to a namespace (e.g., App\Entities):
 * - \DateTime should become \DateTime
 * - \Exception should become \Exception
 * - \ArrayObject should become \ArrayObject
 * - \GlobalHelper reference should become \GlobalHelper
 */
class GlobalCart
{
    private array $items = [];
    private \DateTime $createdAt;
    private ?\DateTime $updatedAt = null;
    private \GlobalHelper $helper;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->helper = new \GlobalHelper();
    }

    public function addItem(string $name, float $price, int $quantity): void
    {
        $this->items[] = [
            'name' => $name,
            'price' => $price,
            'quantity' => $quantity,
            'added_at' => new \DateTime()
        ];
        $this->updatedAt = new \DateTime();
    }

    public function getTotal(): float
    {
        $total = 0.0;
        foreach ($this->items as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        return $total;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }

    public function clear(): void
    {
        $this->items = [];
        $this->updatedAt = new \DateTime();
    }

    public function toArray(): \ArrayObject
    {
        return new \ArrayObject([
            'items' => $this->items,
            'total' => $this->getTotal(),
            'created_at' => $this->createdAt->format('Y-m-d H:i:s')
        ]);
    }

    public function validate(): void
    {
        if (empty($this->items)) {
            throw new \Exception('Cart is empty');
        }

        foreach ($this->items as $item) {
            if ($item['price'] < 0) {
                throw new \InvalidArgumentException('Price cannot be negative');
            }
        }
    }
}
