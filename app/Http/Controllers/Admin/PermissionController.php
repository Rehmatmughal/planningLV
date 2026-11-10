<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    private function isSuperAdmin(?\Illuminate\Contracts\Auth\Authenticatable $user): bool
    {
        return $user !== null
            && method_exists($user, 'hasRole')
            && $user->hasRole('super-admin');
    }

    public function index()
    {
        $permissions = Permission::query()
            ->withCount('roles')
            ->orderBy('name')
            ->get();

        return view('admin.permissions.index', compact('permissions'));
    }

    public function create(Request $request)
    {
        if (! $this->isSuperAdmin($request->user())) {
            abort(403, 'Only a super-admin may create permissions.');
        }

        return view('admin.permissions.create');
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin($request->user())) {
            abort(403, 'Only a super-admin may create permissions.');
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('permissions', 'name')->where(
                    fn ($query) => $query->where('guard_name', 'web')
                ),
            ],
        ]);

        Permission::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'Permission created');
    }

    public function edit(Permission $permission)
    {
        $permission->loadCount('roles');

        return view('admin.permissions.edit', compact('permission'));
    }

    /**
     * Permission names are immutable for all users, including super-admin.
     */
    public function update(Request $request, Permission $permission)
    {
        abort(403, 'Permission names cannot be changed.');
    }

    public function destroy(Request $request, Permission $permission)
    {
        if (! $this->isSuperAdmin($request->user())) {
            abort(403, 'Only a super-admin may delete permissions.');
        }

        if ($permission->roles()->exists()) {
            return back()->with(
                'error',
                'This permission is assigned to one or more roles and cannot be deleted.'
            );
        }

        $permission->delete();

        return redirect()
            ->back()
            ->with('success', 'Permission deleted successfully');
    }
}
