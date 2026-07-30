<?php

namespace Src\Auth\Application\Actions;

use Src\Auth\Domain\Contracts\UserRepositoryInterface;
use Src\Auth\Domain\Entities\User;
use Illuminate\Support\Facades\Hash;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Illuminate\Support\Facades\DB;

class RegisterAction
{
    public function __construct(
        private UserRepositoryInterface $repository
    ) {}

    public function execute(array $data, bool $issueToken = true): array
    {
        return DB::transaction(function () use ($data, $issueToken) {
            $user = new User(
                name: $data['name'],
                email: $data['email'],
                password: Hash::make($data['password'])
            );

            $savedUser = $this->repository->save($user);
            $eloquentUser = UserEloquentModel::findOrFail($savedUser->getId());
            $eloquentUser->syncRoles(['paciente']);

            return [
                'user' => $savedUser,
                'token' => $issueToken
                    ? $eloquentUser->createToken('auth_token')->plainTextToken
                    : null,
            ];
        });
    }
}
