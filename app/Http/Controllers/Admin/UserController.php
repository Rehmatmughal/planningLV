<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller implements HasMiddleware
{
    private const PROTECTED_ROLES = ['admin', 'super-admin'];

    public static function middleware(): array
    {
        return [
            new Middleware(
                'role:admin|super-admin',
                only: [
                    'index',
                    'create',
                    'store',
                    'edit',
                    'update',
                    'destroy',
                ]
            ),
        ];
    }

    /**
     * Normalize a role name for reserved/protected comparisons.
     * Does not mutate persisted records — comparison only.
     */
    private function normalizeRoleName(?string $name): string
    {
        return strtolower(trim((string) $name));
    }

    private function isReservedRoleName(?string $name): bool
    {
        return in_array($this->normalizeRoleName($name), self::PROTECTED_ROLES, true);
    }

    private function availableRoles(User $actor): array
    {
        $names = Role::query()->pluck('name')->all();

        if ($actor->hasRole('super-admin')) {
            return $names;
        }

        return array_values(array_filter(
            $names,
            fn (string $name): bool => ! $this->isReservedRoleName($name)
        ));
    }

    private function targetHasProtectedRole(User $target): bool
    {
        return $target->getRoleNames()->contains(
            fn ($name): bool => $this->isReservedRoleName($name)
        );
    }

    /**
     * Block operations that would leave zero holders of a canonical core role.
     * Counts Spatie role records named exactly admin / super-admin only.
     *
     * @param  string|null  $newRole  Replacement role for updates; null means deletion (all roles removed).
     */
    private function ensureNotRemovingLastCoreRoleHolder(User $target, ?string $newRole = null): void
    {
        $normalizedNew = $newRole === null
            ? null
            : $this->normalizeRoleName($newRole);

        foreach (self::PROTECTED_ROLES as $coreRole) {
            if (! $target->hasRole($coreRole)) {
                continue;
            }

            if ($normalizedNew === $coreRole) {
                continue;
            }

            if (User::role($coreRole)->count() > 1) {
                continue;
            }

            if ($newRole === null) {
                abort(
                    403,
                    "The last {$coreRole} account cannot be deleted."
                );
            }

            abort(
                403,
                "The last {$coreRole} cannot be demoted."
            );
        }
    }

    private function ensureCanManageTarget(
        Request $request,
        User $target
    ): void {
        $actor = $request->user();

        if (! $actor->hasRole('super-admin')) {
            if (
                $actor->id === $target->id ||
                $this->targetHasProtectedRole($target)
            ) {
                abort(403, 'You are not allowed to manage this account.');
            }
        }
    }

    public function index()
    {
        $permissions = Permission::all();

        $users = User::with('roles')->get();

        return view(
            'admin.users.index',
            compact('users', 'permissions')
        );
    }

    public function create(Request $request)
    {
        $roles = $this->availableRoles($request->user());

        return view('admin.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $allowedRoles = $this->availableRoles($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
            'role' => [
                'required',
                Rule::in($allowedRoles),
            ],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->assignRole($validated['role']);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User Created');
    }

    public function edit(Request $request, User $user)
    {
        $this->ensureCanManageTarget($request, $user);

        $roles = $this->availableRoles($request->user());

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureCanManageTarget($request, $user);

        $actor = $request->user();
        $isEditingOwnAccount = $actor->id === $user->id;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];

        if ($isEditingOwnAccount) {
            // Super-admin may update their details,
            // but cannot change their own role here.
            $rules['role'] = ['nullable', 'string'];
        } else {
            $rules['role'] = [
                'required',
                Rule::in($this->availableRoles($actor)),
            ];
        }

        $validated = $request->validate($rules);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if (! $isEditingOwnAccount) {
            $newRole = $validated['role'];

            $this->ensureNotRemovingLastCoreRoleHolder($user, $newRole);

            $user->syncRoles([$newRole]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User Updated');
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required'],
            'new_password' => [
                'required',
                'string',
                'min:6',
                'confirmed',
            ],
        ]);

        $user = Auth::user();

        if (! $user) {
            abort(401);
        }

        if (! Hash::check(
            $validated['current_password'],
            $user->password
        )) {
            return back()->with(
                'error',
                'Current password is incorrect'
            );
        }

        $user->password = Hash::make($validated['new_password']);
        $user->save();

        return back()->with(
            'success',
            'Password changed successfully'
        );
    }

    public function destroy(Request $request, User $user)
    {
        $this->ensureCanManageTarget($request, $user);

        $actor = $request->user();

        if ($actor->id === $user->id) {
            abort(403, 'You cannot delete your own account here.');
        }

        $this->ensureNotRemovingLastCoreRoleHolder($user, null);

        $user->delete();

        return back()->with('success', 'User Deleted');
    }
}
