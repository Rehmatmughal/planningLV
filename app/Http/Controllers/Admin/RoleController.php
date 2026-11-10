<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    private const PROTECTED_ROLES = ['super-admin', 'admin'];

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

    private function isProtectedRole(Role $role): bool
    {
        return $this->isReservedRoleName($role->name);
    }

    private function isSuperAdmin(?\Illuminate\Contracts\Auth\Authenticatable $user): bool
    {
        return $user !== null
            && method_exists($user, 'hasRole')
            && $user->hasRole('super-admin');
    }

    /**
     * Permissions the actor may assign.
     * Super-admin may assign any web-guard permission (Gate::before; may lack explicit rows).
     * Ordinary admin may assign only permissions they currently possess (web guard).
     *
     * @return list<string>
     */
    private function assignablePermissionNames(Request $request): array
    {
        $actor = $request->user();

        if ($this->isSuperAdmin($actor)) {
            return Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->pluck('name')
                ->all();
        }

        return $actor
            ->getAllPermissions()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->unique()
            ->values()
            ->all();
    }

    private function permissionsForForm(Request $request)
    {
        $names = $this->assignablePermissionNames($request);

        return Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $names)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array{name: string, permissions: array<int, string>}
     */
    private function validatedRolePayload(Request $request, ?Role $role = null): array
    {
        $assignable = $this->assignablePermissionNames($request);

        $uniqueName = Rule::unique('roles', 'name')
            ->where(fn ($query) => $query->where('guard_name', 'web'));

        if ($role !== null) {
            $uniqueName = $uniqueName->ignore($role->id);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                $uniqueName,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->isReservedRoleName(is_string($value) ? $value : null)) {
                        $fail('This role name is reserved and cannot be used.');
                    }
                },
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'string',
                'distinct',
                Rule::in($assignable),
            ],
        ]);

        return [
            'name' => $validated['name'],
            'permissions' => array_values(array_unique($validated['permissions'] ?? [])),
        ];
    }

    public function index()
    {
        $roles = Role::query()->orderBy('name')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function create(Request $request)
    {
        $permissions = $this->permissionsForForm($request);

        return view('admin.roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $payload = $this->validatedRolePayload($request);

        $role = Role::create([
            'name' => $payload['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($payload['permissions']);

        return redirect()->route('admin.roles.index')
            ->with('success', 'Role created');
    }

    public function edit(Request $request, Role $role)
    {
        // Ordinary admin cannot open the edit form for protected core roles.
        if ($this->isProtectedRole($role) && ! $this->isSuperAdmin($request->user())) {
            abort(403, 'You are not allowed to edit this role.');
        }

        $permissions = $this->permissionsForForm($request);
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        $isProtectedRole = $this->isProtectedRole($role);

        return view('admin.roles.edit', compact(
            'role',
            'permissions',
            'rolePermissions',
            'isProtectedRole'
        ));
    }

    public function update(Request $request, Role $role)
    {
        $actor = $request->user();
        $isProtected = $this->isProtectedRole($role);

        if ($isProtected) {
            // Protected identity: no rename/delete for anyone, including super-admin.
            if ((string) $request->input('name') !== $role->name) {
                abort(403, 'Protected role names cannot be changed.');
            }

            // Only super-admin may modify core-role permissions.
            if (! $this->isSuperAdmin($actor)) {
                abort(403, 'You are not allowed to modify this role.');
            }

            $assignable = $this->assignablePermissionNames($request);

            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'permissions' => ['nullable', 'array'],
                'permissions.*' => [
                    'string',
                    'distinct',
                    Rule::in($assignable),
                ],
            ]);

            // Re-check persisted identity after validation; never trust rename attempts.
            if ($validated['name'] !== $role->name) {
                abort(403, 'Protected role names cannot be changed.');
            }

            $permissions = array_values(array_unique($validated['permissions'] ?? []));
            $role->syncPermissions($permissions);

            return redirect()->route('admin.roles.index')
                ->with('success', 'Role updated');
        }

        $payload = $this->validatedRolePayload($request, $role);
        $assignable = $this->assignablePermissionNames($request);

        $role->update([
            'name' => $payload['name'],
        ]);

        // Ordinary admins may only toggle permissions they possess. Preserve any
        // existing role permissions outside their allowlist so a partial form
        // submit cannot strip privileges they are not allowed to manage.
        if ($this->isSuperAdmin($actor)) {
            $role->syncPermissions($payload['permissions']);
        } else {
            $preserved = $role->permissions
                ->pluck('name')
                ->reject(fn (string $name) => in_array($name, $assignable, true))
                ->values()
                ->all();

            $role->syncPermissions(array_values(array_unique(array_merge(
                $preserved,
                $payload['permissions']
            ))));
        }

        return redirect()->route('admin.roles.index')
            ->with('success', 'Role updated');
    }

    public function destroy(Role $role)
    {
        // Resolve protection from the persisted role record, not the request body.
        if ($this->isProtectedRole($role)) {
            abort(403, 'This role cannot be deleted.');
        }

        DB::table('model_has_roles')->where('role_id', $role->id)->delete();
        DB::table('role_has_permissions')->where('role_id', $role->id)->delete();

        $role->delete();

        return back()->with('success', 'Role deleted');
    }
}
