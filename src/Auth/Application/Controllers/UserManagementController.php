<?php

namespace Src\Auth\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Auth\Infrastructure\Requests\AssignUserRoleRequest;
use Src\Auth\Infrastructure\Requests\UpdateUserStatusRequest;

class UserManagementController extends Controller
{
    public function index(): Response
    {
        $users = UserEloquentModel::query()
            ->with('roles:id,name')
            ->orderBy('name')
            ->paginate(20)
            ->through(fn (UserEloquentModel $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'isActive' => $user->is_active,
                'role' => $user->roles->first()?->name,
            ]);

        return Inertia::render('Auth/Users/Index', [
            'users' => $users,
            'roleOptions' => collect(config('roles.labels', []))
                ->map(fn (string $label, string $value) => compact('label', 'value'))
                ->values(),
        ]);
    }

    public function updateStatus(
        UpdateUserStatusRequest $request,
        UserEloquentModel $user
    ): RedirectResponse {
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($user, $isActive): void {
            $activeAdministratorIds = $this->lockActiveAdministratorIds();
            $lockedUser = UserEloquentModel::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUser->is_active && !$isActive && $lockedUser->hasRole('administrador')) {
                $this->ensureAnotherActiveAdministratorExists($lockedUser, $activeAdministratorIds);
            }

            $lockedUser->update(['is_active' => $isActive]);
        });

        return back()->with('success', 'Estado del usuario actualizado.');
    }

    public function updateRole(
        AssignUserRoleRequest $request,
        UserEloquentModel $user
    ): RedirectResponse {
        $role = $request->string('role')->toString();

        DB::transaction(function () use ($user, $role): void {
            $activeAdministratorIds = $this->lockActiveAdministratorIds();
            $lockedUser = UserEloquentModel::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUser->is_active && $lockedUser->hasRole('administrador') && $role !== 'administrador') {
                $this->ensureAnotherActiveAdministratorExists($lockedUser, $activeAdministratorIds);
            }

            $lockedUser->syncRoles([$role]);
        });

        return back()->with('success', 'Rol del usuario actualizado.');
    }

    private function lockActiveAdministratorIds(): Collection
    {
        return UserEloquentModel::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query
                ->where('name', 'administrador')
                ->where('guard_name', config('roles.guard', 'web')))
            ->orderBy('users.id')
            ->lockForUpdate()
            ->pluck('users.id');
    }

    private function ensureAnotherActiveAdministratorExists(
        UserEloquentModel $user,
        Collection $activeAdministratorIds
    ): void {
        if ($activeAdministratorIds->count() <= 1 && $activeAdministratorIds->contains($user->id)) {
            throw ValidationException::withMessages([
                'user' => 'Debe existir al menos un administrador activo.',
            ]);
        }
    }
}
