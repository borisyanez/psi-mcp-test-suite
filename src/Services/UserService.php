<?php

namespace App\Services;

use App\Models\User;
use App\Models\Product;
use DateTime;
use Exception;
use InvalidArgumentException;

/**
 * Test Case: Service Class with Cross-Namespace References
 *
 * When User is moved to App\Entities:
 * - use App\Models\User should become use App\Entities\User
 *
 * When this class is moved to App\Core\Services:
 * - Namespace should update
 * - use statements should remain (they're absolute)
 */
class UserService
{
    private array $users = [];
    private int $nextId = 1;

    public function createUser(string $name, string $email): User
    {
        if (empty($name)) {
            throw new InvalidArgumentException('Name cannot be empty');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address');
        }

        $user = new User($this->nextId++, $name, $email);
        $this->users[$user->getId()] = $user;

        return $user;
    }

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function findByEmail(string $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->getEmail() === $email) {
                return $user;
            }
        }
        return null;
    }

    public function getAllUsers(): array
    {
        return array_values($this->users);
    }

    public function deleteUser(int $id): bool
    {
        if (!isset($this->users[$id])) {
            return false;
        }

        unset($this->users[$id]);
        return true;
    }

    public function recordUserLogin(User $user): void
    {
        $user->recordLogin();
    }

    public function getUsersCreatedAfter(DateTime $date): array
    {
        return array_filter($this->users, function (User $user) use ($date) {
            return $user->getCreatedAt() > $date;
        });
    }

    public function assignProductToUser(User $user, Product $product): void
    {
        $product->setCreatedBy($user);
    }
}
