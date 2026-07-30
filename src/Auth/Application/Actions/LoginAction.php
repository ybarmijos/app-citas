<?php

namespace Src\Auth\Application\Actions;

use Src\Auth\Domain\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use Src\Auth\Infrastructure\Models\UserEloquentModel;

class LoginAction
{
    public function __construct(
        private UserRepositoryInterface $repository
    ) {}

    public function execute(array $credentials, bool $issueToken = true): ?array
    {
        if (!Auth::guard('web')->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], (bool) ($credentials['remember'] ?? false))) {
            return null;
        }

        $user = $this->repository->findByEmail($credentials['email']);
        if (!$user) {
            return null;
        }

        $eloquentUser = UserEloquentModel::findOrFail($user->getId());
        $token = $issueToken
            ? $eloquentUser->createToken('auth_token')->plainTextToken
            : null;

        return [
            'user' => $user,
            'token' => $token
        ];
    }
}
