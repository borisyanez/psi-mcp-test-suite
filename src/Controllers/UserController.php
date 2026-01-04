<?php

namespace App\Controllers;

use App\Models\User;
use App\Services\UserService;
use DateTime;
use Exception;
use JsonException;

/**
 * Test Case: Controller with Multiple Dependencies
 *
 * When UserService is moved:
 * - use App\Services\UserService should update
 *
 * When User is moved:
 * - use App\Models\User should update
 */
class UserController
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index(): array
    {
        $users = $this->userService->getAllUsers();

        return array_map(function (User $user) {
            return $user->jsonSerialize();
        }, $users);
    }

    public function show(int $id): ?array
    {
        $user = $this->userService->findById($id);

        if ($user === null) {
            return null;
        }

        return $user->jsonSerialize();
    }

    public function store(array $data): array
    {
        $name = $data['name'] ?? '';
        $email = $data['email'] ?? '';

        try {
            $user = $this->userService->createUser($name, $email);
            return [
                'success' => true,
                'user' => $user->jsonSerialize()
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    public function destroy(int $id): array
    {
        $deleted = $this->userService->deleteUser($id);

        return [
            'success' => $deleted,
            'message' => $deleted ? 'User deleted' : 'User not found'
        ];
    }

    public function login(int $id): array
    {
        $user = $this->userService->findById($id);

        if ($user === null) {
            return [
                'success' => false,
                'error' => 'User not found'
            ];
        }

        $this->userService->recordUserLogin($user);

        return [
            'success' => true,
            'last_login' => $user->getLastLogin()->format('Y-m-d H:i:s')
        ];
    }

    public function getRecentUsers(): array
    {
        $yesterday = new DateTime('-1 day');
        $users = $this->userService->getUsersCreatedAfter($yesterday);

        return array_map(function (User $user) {
            return $user->jsonSerialize();
        }, $users);
    }
}
