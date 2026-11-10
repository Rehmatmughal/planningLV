<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    foreach ([
        'dashboard.view',
        'role.view',
        'role.create',
        'role.edit',
        'role.delete',
        'user.view',
        'user.create',
        'user.edit',
        'user.delete',
        'project.view',
        'block.view',
    ] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    Permission::firstOrCreate(['name' => 'api.only', 'guard_name' => 'api']);

    foreach (['super-admin', 'admin', 'staff', 'guest'] as $roleName) {
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    }
});

function phase1cUser(string $role, array $permissions = []): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    if ($permissions !== []) {
        $user->givePermissionTo($permissions);
    }

    return $user;
}

function phase1cAdminWithRolePerms(array $extraPermissions = []): User
{
    return phase1cUser('admin', array_values(array_unique(array_merge([
        'role.view',
        'role.create',
        'role.edit',
        'role.delete',
    ], $extraPermissions))));
}

function phase1cRolePermissionNames(string $roleName): array
{
    $role = Role::findByName($roleName, 'web');

    return $role->permissions()->pluck('name')->sort()->values()->all();
}

test('admin cannot create reserved super-admin or admin roles', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);

    foreach (['super-admin', 'admin'] as $reserved) {
        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => $reserved,
            'permissions' => ['project.view'],
        ]);

        $response->assertSessionHasErrors('name');
        expect(Role::where('name', $reserved)->count())->toBe(1);
    }
});

test('admin cannot create reserved role name case or whitespace variants', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);
    $beforeRoleCount = Role::query()->count();
    $beforePivotCount = DB::table('role_has_permissions')->count();

    foreach (['SUPER-ADMIN', 'Super-Admin', ' super-admin ', 'ADMIN', ' Admin '] as $variant) {
        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => $variant,
            'permissions' => ['project.view'],
        ]);

        $response->assertSessionHasErrors('name');
        expect(Role::where('name', $variant)->exists())->toBeFalse();
    }

    expect(Role::query()->count())->toBe($beforeRoleCount);
    expect(DB::table('role_has_permissions')->count())->toBe($beforePivotCount);
    expect(Role::where('name', 'super-admin')->count())->toBe(1);
    expect(Role::where('name', 'admin')->count())->toBe(1);
});

test('admin cannot rename a non-core role to a reserved name', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);
    $custom = Role::create(['name' => 'auditor', 'guard_name' => 'web']);

    foreach (['super-admin', 'admin'] as $reserved) {
        $response = $this->actingAs($admin)->put(route('admin.roles.update', $custom), [
            'name' => $reserved,
            'permissions' => ['project.view'],
        ]);

        $response->assertSessionHasErrors('name');
        $custom->refresh();
        expect($custom->name)->toBe('auditor');
        expect(Role::where('name', $reserved)->count())->toBe(1);
    }
});

test('admin cannot rename a non-core role to reserved case or whitespace variants', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);
    $custom = Role::create(['name' => 'auditor-rename', 'guard_name' => 'web']);
    $custom->syncPermissions(['project.view']);
    $beforePerms = $custom->permissions()->pluck('name')->sort()->values()->all();
    $beforePivotCount = DB::table('role_has_permissions')->where('role_id', $custom->id)->count();

    foreach (['SUPER-ADMIN', 'Super-Admin', ' super-admin ', 'ADMIN', ' Admin '] as $variant) {
        $response = $this->actingAs($admin)->put(route('admin.roles.update', $custom), [
            'name' => $variant,
            'permissions' => ['project.view'],
        ]);

        $response->assertSessionHasErrors('name');
        $custom->refresh();
        expect($custom->name)->toBe('auditor-rename');
        expect(Role::where('name', $variant)->exists())->toBeFalse();
        expect($custom->permissions()->pluck('name')->sort()->values()->all())->toBe($beforePerms);
        expect(DB::table('role_has_permissions')->where('role_id', $custom->id)->count())->toBe($beforePivotCount);
    }
});

test('ordinary custom role names remain accepted', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);

    $this->actingAs($admin)->post(route('admin.roles.store'), [
        'name' => 'field-auditor',
        'permissions' => ['project.view'],
    ])->assertRedirect(route('admin.roles.index'));

    expect(Role::where('name', 'field-auditor')->exists())->toBeTrue();
});

test('persisted unusual protected role name variants remain protected', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);
    // Simulate an oddly cased persisted record without altering canonical core rows.
    $odd = Role::create(['name' => 'ADMIN', 'guard_name' => 'web']);
    $odd->syncPermissions(['project.view']);
    $beforePerms = $odd->permissions()->pluck('name')->sort()->values()->all();

    $this->actingAs($admin)->delete(route('admin.roles.destroy', $odd))->assertForbidden();
    $this->actingAs($admin)->put(route('admin.roles.update', $odd), [
        'name' => 'not-admin-anymore',
        'permissions' => ['project.view'],
    ])->assertForbidden();

    $odd->refresh();
    expect($odd->name)->toBe('ADMIN');
    expect(Role::where('id', $odd->id)->exists())->toBeTrue();
    expect($odd->permissions()->pluck('name')->sort()->values()->all())->toBe($beforePerms);
});

test('admin and super-admin cannot rename protected core roles', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);
    $super = phase1cUser('super-admin');

    foreach (['super-admin', 'admin'] as $coreName) {
        $role = Role::findByName($coreName, 'web');

        $this->actingAs($admin)->put(route('admin.roles.update', $role), [
            'name' => $coreName.'-renamed',
            'permissions' => [],
        ])->assertForbidden();

        $this->actingAs($super)->put(route('admin.roles.update', $role), [
            'name' => $coreName.'-renamed',
            'permissions' => ['project.view'],
        ])->assertForbidden();

        $role->refresh();
        expect($role->name)->toBe($coreName);
    }
});

test('admin and super-admin cannot delete protected core roles', function () {
    $admin = phase1cAdminWithRolePerms();
    $super = phase1cUser('super-admin');

    foreach (['super-admin', 'admin'] as $coreName) {
        $role = Role::findByName($coreName, 'web');
        $beforePerms = phase1cRolePermissionNames($coreName);

        $this->actingAs($admin)->delete(route('admin.roles.destroy', $role))->assertForbidden();
        $this->actingAs($super)->delete(route('admin.roles.destroy', $role))->assertForbidden();

        expect(Role::where('name', $coreName)->exists())->toBeTrue();
        expect(phase1cRolePermissionNames($coreName))->toBe($beforePerms);
        expect(DB::table('roles')->where('id', $role->id)->exists())->toBeTrue();
    }
});

test('admin cannot update core role permissions and database state is unchanged', function () {
    $admin = phase1cAdminWithRolePerms(['project.view', 'block.view']);
    $core = Role::findByName('admin', 'web');
    $core->syncPermissions(['role.view']);
    $before = phase1cRolePermissionNames('admin');

    $this->actingAs($admin)->put(route('admin.roles.update', $core), [
        'name' => 'admin',
        'permissions' => ['project.view', 'block.view'],
    ])->assertForbidden();

    expect(phase1cRolePermissionNames('admin'))->toBe($before);

    $superRole = Role::findByName('super-admin', 'web');
    $superBefore = phase1cRolePermissionNames('super-admin');

    $this->actingAs($admin)->put(route('admin.roles.update', $superRole), [
        'name' => 'super-admin',
        'permissions' => ['project.view'],
    ])->assertForbidden();

    expect(phase1cRolePermissionNames('super-admin'))->toBe($superBefore);
});

test('super-admin can update core role permissions without renaming', function () {
    $super = phase1cUser('super-admin');
    $adminRole = Role::findByName('admin', 'web');
    $adminRole->syncPermissions(['role.view']);

    $this->actingAs($super)->put(route('admin.roles.update', $adminRole), [
        'name' => 'admin',
        'permissions' => ['role.view', 'project.view'],
    ])->assertRedirect(route('admin.roles.index'));

    $adminRole->refresh();
    expect($adminRole->name)->toBe('admin');
    expect($adminRole->hasPermissionTo('project.view'))->toBeTrue();
    expect($adminRole->hasPermissionTo('role.view'))->toBeTrue();
});

test('admin can create ordinary role with possessed permissions only', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);

    $this->actingAs($admin)->post(route('admin.roles.store'), [
        'name' => 'auditor',
        'permissions' => ['project.view'],
    ])->assertRedirect(route('admin.roles.index'));

    $role = Role::findByName('auditor', 'web');
    expect($role->hasPermissionTo('project.view'))->toBeTrue();
    expect($role->permissions)->toHaveCount(1);
});

test('admin cannot assign unpossessed nonexistent or incompatible-guard permissions', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);

    $this->actingAs($admin)->post(route('admin.roles.store'), [
        'name' => 'bad-role-unpossessed',
        'permissions' => ['block.view'],
    ])->assertSessionHasErrors('permissions.0');
    expect(Role::where('name', 'bad-role-unpossessed')->exists())->toBeFalse();

    $this->actingAs($admin)->post(route('admin.roles.store'), [
        'name' => 'bad-role-missing',
        'permissions' => ['does.not.exist'],
    ])->assertSessionHasErrors('permissions.0');
    expect(Role::where('name', 'bad-role-missing')->exists())->toBeFalse();

    $this->actingAs($admin)->post(route('admin.roles.store'), [
        'name' => 'bad-role-api-guard',
        'permissions' => ['api.only'],
    ])->assertSessionHasErrors('permissions.0');
    expect(Role::where('name', 'bad-role-api-guard')->exists())->toBeFalse();
});

test('admin can manage non-core staff guest and custom roles', function () {
    $admin = phase1cAdminWithRolePerms(['project.view', 'block.view']);

    $custom = Role::create(['name' => 'custom-ops', 'guard_name' => 'web']);
    $custom->syncPermissions(['project.view']);

    $this->actingAs($admin)->put(route('admin.roles.update', $custom), [
        'name' => 'custom-ops-renamed',
        'permissions' => ['project.view', 'block.view'],
    ])->assertRedirect(route('admin.roles.index'));

    $custom->refresh();
    expect($custom->name)->toBe('custom-ops-renamed');
    expect($custom->hasPermissionTo('block.view'))->toBeTrue();

    $staff = Role::findByName('staff', 'web');
    $this->actingAs($admin)->put(route('admin.roles.update', $staff), [
        'name' => 'staff',
        'permissions' => ['project.view'],
    ])->assertRedirect(route('admin.roles.index'));
    expect($staff->fresh()->hasPermissionTo('project.view'))->toBeTrue();

    $guest = Role::findByName('guest', 'web');
    $this->actingAs($admin)->put(route('admin.roles.update', $guest), [
        'name' => 'guest',
        'permissions' => [],
    ])->assertRedirect(route('admin.roles.index'));

    $deletable = Role::create(['name' => 'temp-role', 'guard_name' => 'web']);
    $this->actingAs($admin)->delete(route('admin.roles.destroy', $deletable))
        ->assertRedirect();
    expect(Role::where('name', 'temp-role')->exists())->toBeFalse();
});

test('admin empty permission update preserves unowned permissions on non-core role', function () {
    $admin = phase1cAdminWithRolePerms(['project.view']);
    $role = Role::create(['name' => 'mixed-role', 'guard_name' => 'web']);
    $role->syncPermissions(['project.view', 'block.view']);

    $this->actingAs($admin)->put(route('admin.roles.update', $role), [
        'name' => 'mixed-role',
        'permissions' => [],
    ])->assertRedirect(route('admin.roles.index'));

    $role->refresh();
    expect($role->hasPermissionTo('project.view'))->toBeFalse();
    expect($role->hasPermissionTo('block.view'))->toBeTrue();
});

test('staff guest and anonymous cannot access role management', function () {
    $this->get(route('admin.roles.index'))->assertRedirect(route('login'));

    foreach (['staff', 'guest'] as $roleName) {
        $user = phase1cUser($roleName, ['dashboard.view']);

        $this->actingAs($user)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.roles.create'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.roles.store'), ['name' => 'x'])->assertForbidden();
    }
});

test('index ui hides protected actions for admin and create without role.create', function () {
    $admin = phase1cAdminWithRolePerms();

    $html = $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk()->getContent();

    expect($html)->toContain('Create Role');
    expect($html)->toContain(route('admin.roles.create', absolute: false));

    // Protected roles should not expose edit/delete URLs for ordinary admin.
    $super = Role::findByName('super-admin', 'web');
    $adminRole = Role::findByName('admin', 'web');
    expect($html)->not->toContain(route('admin.roles.edit', $super, absolute: false));
    expect($html)->not->toContain(route('admin.roles.destroy', $super, absolute: false));
    expect($html)->not->toContain(route('admin.roles.edit', $adminRole, absolute: false));
    expect($html)->not->toContain(route('admin.roles.destroy', $adminRole, absolute: false));

    $viewer = phase1cUser('admin', ['role.view']);
    $viewerHtml = $this->actingAs($viewer)->get(route('admin.roles.index'))->assertOk()->getContent();
    expect($viewerHtml)->not->toContain('Create Role');
});

test('super-admin can open core role edit for permission management', function () {
    $super = phase1cUser('super-admin');
    $adminRole = Role::findByName('admin', 'web');

    $html = $this->actingAs($super)->get(route('admin.roles.edit', $adminRole))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Protected role name cannot be changed');
    expect($html)->toContain('project.view');
});

test('super-admin can manage non-core roles', function () {
    $super = phase1cUser('super-admin');

    $this->actingAs($super)->post(route('admin.roles.store'), [
        'name' => 'ops-lead',
        'permissions' => ['project.view'],
    ])->assertRedirect(route('admin.roles.index'));

    expect(Role::where('name', 'ops-lead')->exists())->toBeTrue();
});

test('user controller regression admin cannot assign protected roles but can assign staff', function () {
    $admin = phase1cUser('admin', [
        'user.view',
        'user.create',
        'user.edit',
        'user.delete',
    ]);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'No Super',
        'email' => 'no-super@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'super-admin',
    ])->assertSessionHasErrors('role');
    expect(User::where('email', 'no-super@example.com')->exists())->toBeFalse();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'No Admin Role',
        'email' => 'no-admin-role@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
    ])->assertSessionHasErrors('role');
    expect(User::where('email', 'no-admin-role@example.com')->exists())->toBeFalse();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Staff User',
        'email' => 'staff-ok@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'staff',
    ])->assertRedirect(route('admin.users.index'));

    $created = User::where('email', 'staff-ok@example.com')->first();
    expect($created)->not->toBeNull();
    expect($created->hasRole('staff'))->toBeTrue();
});

test('user controller regression admin cannot manage protected accounts', function () {
    $admin = phase1cUser('admin', ['user.view', 'user.edit', 'user.delete']);
    $superTarget = phase1cUser('super-admin');
    $adminTarget = phase1cUser('admin');

    $this->actingAs($admin)->get(route('admin.users.edit', $superTarget))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.users.edit', $adminTarget))->assertForbidden();
    $this->actingAs($admin)->delete(route('admin.users.destroy', $superTarget))->assertForbidden();
});

test('user controller regression last super-admin protections remain intact', function () {
    $super = phase1cUser('super-admin');
    expect(User::role('super-admin')->count())->toBe(1);

    // Own-account update ignores role change by design (cannot self-demote here).
    $this->actingAs($super)->put(route('admin.users.update', $super), [
        'name' => $super->name,
        'email' => $super->email,
        'role' => 'admin',
    ])->assertRedirect(route('admin.users.index'));
    expect($super->fresh()->hasRole('super-admin'))->toBeTrue();

    // Self-delete is blocked.
    $this->actingAs($super)->delete(route('admin.users.destroy', $super))->assertForbidden();
    expect(User::role('super-admin')->count())->toBe(1);

    $otherSuper = phase1cUser('super-admin');
    expect(User::role('super-admin')->count())->toBe(2);

    // With two supers, demoting one is allowed and leaves a single super-admin.
    $this->actingAs($super)->put(route('admin.users.update', $otherSuper), [
        'name' => $otherSuper->name,
        'email' => $otherSuper->email,
        'role' => 'admin',
    ])->assertRedirect(route('admin.users.index'));

    expect($otherSuper->fresh()->hasRole('admin'))->toBeTrue();
    expect(User::role('super-admin')->count())->toBe(1);

    // Former super (now admin) cannot manage or delete the remaining super-admin.
    $this->actingAs($otherSuper)->put(route('admin.users.update', $super), [
        'name' => $super->name,
        'email' => $super->email,
        'role' => 'admin',
    ])->assertForbidden();
    expect($super->fresh()->hasRole('super-admin'))->toBeTrue();

    $this->actingAs($otherSuper)->delete(route('admin.users.destroy', $super))->assertForbidden();
    expect(User::role('super-admin')->count())->toBe(1);
});
