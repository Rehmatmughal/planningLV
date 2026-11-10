<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    foreach ([
        'dashboard.view',
        'permission.view',
        'permission.create',
        'permission.edit',
        'permission.delete',
        'role.view',
        'role.create',
        'role.edit',
        'role.delete',
        'project.view',
    ] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    foreach (['super-admin', 'admin', 'staff', 'guest'] as $roleName) {
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    }
});

function phase1dUser(string $role, array $permissions = []): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    if ($permissions !== []) {
        $user->givePermissionTo($permissions);
    }

    return $user;
}

function phase1dAdminWithPermissionPerms(): User
{
    // Mirrors production: admin may hold permission.* rows but must still be blocked.
    return phase1dUser('admin', [
        'permission.view',
        'permission.create',
        'permission.edit',
        'permission.delete',
    ]);
}

test('anonymous user cannot access permission management', function () {
    $this->get(route('admin.permissions.index'))->assertRedirect(route('login'));
    $this->get(route('admin.permissions.create'))->assertRedirect(route('login'));
    $this->post(route('admin.permissions.store'), ['name' => 'x'])->assertRedirect(route('login'));
});

test('staff and guest cannot create permissions', function () {
    foreach (['staff', 'guest'] as $roleName) {
        $user = phase1dUser($roleName, ['dashboard.view', 'permission.create']);

        $this->actingAs($user)->get(route('admin.permissions.create'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.permissions.store'), [
            'name' => 'staff-created.perm',
        ])->assertForbidden();

        expect(Permission::where('name', 'staff-created.perm')->exists())->toBeFalse();
    }
});

test('ordinary admin cannot create permissions even with permission.create', function () {
    $admin = phase1dAdminWithPermissionPerms();

    $this->actingAs($admin)->get(route('admin.permissions.create'))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.permissions.store'), [
        'name' => 'admin-created.perm',
    ])->assertForbidden();

    expect(Permission::where('name', 'admin-created.perm')->exists())->toBeFalse();
});

test('super-admin can create a permission that is not auto-assigned to any role', function () {
    $super = phase1dUser('super-admin');

    $this->actingAs($super)->get(route('admin.permissions.create'))->assertOk();

    $this->actingAs($super)->post(route('admin.permissions.store'), [
        'name' => 'phase1d.unused.create',
    ])->assertRedirect(route('admin.permissions.index'));

    $permission = Permission::where('name', 'phase1d.unused.create')->where('guard_name', 'web')->first();
    expect($permission)->not->toBeNull();
    expect($permission->roles()->count())->toBe(0);
    expect(DB::table('role_has_permissions')->where('permission_id', $permission->id)->count())->toBe(0);
});

test('ordinary admin and super-admin cannot rename permissions', function () {
    $admin = phase1dAdminWithPermissionPerms();
    $super = phase1dUser('super-admin');
    $permission = Permission::findByName('project.view', 'web');
    $original = $permission->name;

    $this->actingAs($admin)->put(route('admin.permissions.update', $permission), [
        'name' => 'renamed.by.admin',
    ])->assertForbidden();

    $this->actingAs($super)->put(route('admin.permissions.update', $permission), [
        'name' => 'renamed.by.super',
    ])->assertForbidden();

    $this->actingAs($super)->patch(route('admin.permissions.update', $permission), [
        'name' => 'renamed.by.patch',
    ])->assertForbidden();

    $permission->refresh();
    expect($permission->name)->toBe($original);
    expect(Permission::where('name', 'renamed.by.admin')->exists())->toBeFalse();
    expect(Permission::where('name', 'renamed.by.super')->exists())->toBeFalse();
    expect(Permission::where('name', 'renamed.by.patch')->exists())->toBeFalse();
});

test('ordinary admin cannot delete permissions', function () {
    $admin = phase1dAdminWithPermissionPerms();
    $permission = Permission::findByName('project.view', 'web');
    $beforePivot = DB::table('role_has_permissions')->count();

    $this->actingAs($admin)->delete(route('admin.permissions.destroy', $permission))
        ->assertForbidden();

    expect(Permission::where('name', 'project.view')->exists())->toBeTrue();
    expect(DB::table('role_has_permissions')->count())->toBe($beforePivot);
});

test('super-admin cannot delete a permission assigned to admin', function () {
    $super = phase1dUser('super-admin');
    $permission = Permission::findByName('project.view', 'web');
    Role::findByName('admin', 'web')->givePermissionTo($permission);

    $beforePivot = DB::table('role_has_permissions')
        ->where('permission_id', $permission->id)
        ->count();

    $response = $this->actingAs($super)->delete(route('admin.permissions.destroy', $permission));
    $response->assertRedirect();
    $response->assertSessionHas('error');

    expect(Permission::where('name', 'project.view')->exists())->toBeTrue();
    expect(DB::table('role_has_permissions')->where('permission_id', $permission->id)->count())
        ->toBe($beforePivot);
});

test('super-admin cannot delete a permission assigned to a custom role', function () {
    $super = phase1dUser('super-admin');
    $custom = Role::create(['name' => 'custom-ops', 'guard_name' => 'web']);
    $permission = Permission::create(['name' => 'phase1d.custom.assigned', 'guard_name' => 'web']);
    $custom->givePermissionTo($permission);

    $beforePivot = DB::table('role_has_permissions')
        ->where('permission_id', $permission->id)
        ->count();

    $this->actingAs($super)->delete(route('admin.permissions.destroy', $permission))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(Permission::where('name', 'phase1d.custom.assigned')->exists())->toBeTrue();
    expect(DB::table('role_has_permissions')->where('permission_id', $permission->id)->count())
        ->toBe($beforePivot);
    expect($custom->fresh()->hasPermissionTo('phase1d.custom.assigned'))->toBeTrue();
});

test('super-admin can delete a genuinely unused permission', function () {
    $super = phase1dUser('super-admin');
    $permission = Permission::create(['name' => 'phase1d.unused.delete', 'guard_name' => 'web']);
    expect($permission->roles()->exists())->toBeFalse();

    $this->actingAs($super)->delete(route('admin.permissions.destroy', $permission))
        ->assertRedirect();

    expect(Permission::where('name', 'phase1d.unused.delete')->exists())->toBeFalse();
});

test('read-only permission details page does not expose a rename form', function () {
    $admin = phase1dAdminWithPermissionPerms();
    $permission = Permission::findByName('project.view', 'web');

    $html = $this->actingAs($admin)->get(route('admin.permissions.edit', $permission))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Permission Details');
    expect($html)->toContain('immutable');
    expect($html)->not->toContain('Update Permission');
    expect($html)->not->toContain('@method(\'PUT\')');
    expect($html)->not->toContain('name="_method" value="PUT"');
    expect($html)->not->toContain(route('admin.permissions.update', $permission, absolute: false));
});

test('permissions.update route remains registered but forbids rename', function () {
    expect(Route::has('admin.permissions.update'))->toBeTrue();

    $super = phase1dUser('super-admin');
    $permission = Permission::findByName('dashboard.view', 'web');

    $this->actingAs($super)->put(route('admin.permissions.update', $permission), [
        'name' => 'dashboard.view.renamed',
    ])->assertForbidden();

    expect($permission->fresh()->name)->toBe('dashboard.view');
});

test('super-admin gate before still allows permission index without explicit rows', function () {
    $super = phase1dUser('super-admin');

    $this->actingAs($super)->get(route('admin.permissions.index'))->assertOk();
});

test('phase 1c core role rename protection still holds', function () {
    $admin = phase1dUser('admin', ['role.view', 'role.edit', 'project.view']);
    $role = Role::findByName('admin', 'web');

    $this->actingAs($admin)->put(route('admin.roles.update', $role), [
        'name' => 'admin-renamed',
        'permissions' => [],
    ])->assertForbidden();

    expect($role->fresh()->name)->toBe('admin');
});
