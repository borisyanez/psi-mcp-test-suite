<?php

/**
 * Test Case: Global Namespace Class with Multiple References
 *
 * When moved to a namespace (e.g., App\Entities):
 * - All PHP built-in classes should be prefixed with \
 * - GlobalCart and GlobalHelper should be prefixed with \
 * - Interfaces like JsonSerializable should be prefixed with \
 */
class GlobalOrder implements JsonSerializable
{
    private string $id;
    private GlobalCart $cart;
    private DateTime $orderDate;
    private ?DateTime $shippedDate = null;
    private string $status = 'pending';
    private GlobalHelper $helper;

    public function __construct(GlobalCart $cart)
    {
        $this->id = uniqid('order_');
        $this->cart = $cart;
        $this->orderDate = new DateTime();
        $this->helper = new GlobalHelper();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCart(): GlobalCart
    {
        return $this->cart;
    }

    public function getOrderDate(): DateTime
    {
        return $this->orderDate;
    }

    public function ship(): void
    {
        if ($this->status !== 'pending') {
            throw new RuntimeException('Order cannot be shipped');
        }
        $this->status = 'shipped';
        $this->shippedDate = new DateTime();
    }

    public function cancel(): void
    {
        if ($this->status === 'shipped') {
            throw new LogicException('Cannot cancel shipped order');
        }
        $this->status = 'cancelled';
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getTotal(): float
    {
        return $this->cart->getTotal();
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'total' => $this->getTotal(),
            'order_date' => $this->helper->formatDate($this->orderDate),
            'shipped_date' => $this->shippedDate ? $this->helper->formatDate($this->shippedDate) : null,
            'items' => $this->cart->getItems()
        ];
    }

    public function toJson(): string
    {
        return json_encode($this, JSON_THROW_ON_ERROR);
    }
}
