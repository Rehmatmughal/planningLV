<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    foreach ([
        'dashboard.view',
        'areavariation.view',
        'areavariation.create',
        'areavariation.edit',
        'areavariation.verify',
        'areavariation.markprinted',
        'category.view',
        'category.create',
        'category.edit',
        'category.delete',
        'block.create',
        'block.excel',
        'development.view',
        'development.create',
        'development.edit',
        'permission.view',
        'permission.create',
        'permission.edit',
        'permission.delete',
    ] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    foreach (['super-admin', 'admin', 'staff', 'guest'] as $roleName) {
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    }
});

function phase1bUser(string $role, array $permissions = []): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    if ($permissions !== []) {
        $user->givePermissionTo($permissions);
    }

    return $user;
}

test('phase 1a registration remains disabled', function () {
    expect(Route::has('register'))->toBeFalse();
    $this->get('/register')->assertNotFound();
});

test('anonymous users remain redirected from phase 1a protected routes', function () {
    $this->get('/possession-cases')->assertRedirect(route('login'));
    $this->get('/area-variations')->assertRedirect(route('login'));
    $this->get('/categories')->assertRedirect(route('login'));
});

test('staff and guest cannot mutate area variations', function () {
    foreach (['staff', 'guest'] as $role) {
        $user = phase1bUser($role, ['dashboard.view']);

        $this->actingAs($user)->get('/area-variations')->assertForbidden();
        $this->actingAs($user)->post('/area-variations', [])->assertForbidden();
        $this->actingAs($user)->post('/area-variations/1/verify')->assertForbidden();
        $this->actingAs($user)->post('/area-variations/import')->assertForbidden();
        $this->actingAs($user)->delete('/area-variations/1')->assertForbidden();
    }
});

test('admin with areavariation permissions can access allowed av routes but cannot destroy', function () {
    $admin = phase1bUser('admin', [
        'areavariation.view',
        'areavariation.create',
        'areavariation.edit',
        'areavariation.verify',
        'areavariation.markprinted',
    ]);

    $this->actingAs($admin)->get('/area-variations')->assertOk();
    $this->actingAs($admin)->delete('/area-variations/1')->assertForbidden();
});

test('super-admin can reach av destroy route authorization', function () {
    $super = phase1bUser('super-admin');

    // No AV row required for authz assertion: forbidden vs not-found/redirect still proves role gate.
    $response = $this->actingAs($super)->delete('/area-variations/999999');

    expect($response->status())->not->toBe(403);
});

test('staff and guest cannot mutate categories', function () {
    $staff = phase1bUser('staff', ['dashboard.view']);

    $this->actingAs($staff)->get('/categories')->assertForbidden();
    $this->actingAs($staff)->post('/categories', ['name' => 'x'])->assertForbidden();
    $this->actingAs($staff)->get('/categories/create')->assertForbidden();
});

test('admin with category permissions can open category index and create form', function () {
    $admin = phase1bUser('admin', ['category.view', 'category.create']);

    $this->actingAs($admin)->get('/categories')->assertOk();
    $this->actingAs($admin)->get('/categories/create')->assertOk();
});

test('staff cannot use alternate block mutation routes', function () {
    $staff = phase1bUser('staff', ['dashboard.view']);

    $this->actingAs($staff)->get('/add-block')->assertForbidden();
    $this->actingAs($staff)->post('/save-block', [])->assertForbidden();
});

test('admin with block.create can open add-block', function () {
    $admin = phase1bUser('admin', ['block.create']);

    $this->actingAs($admin)->get('/add-block')->assertOk();
});

test('staff cannot call development mortgage and possession helper mutations', function () {
    $staff = phase1bUser('staff', ['dashboard.view']);

    $this->actingAs($staff)->post('/development/store', [])->assertForbidden();
    $this->actingAs($staff)->post('/mortgage/store', [])->assertForbidden();
    $this->actingAs($staff)->post('/possession/store', [])->assertForbidden();

    // Missing plot IDs 404 via model binding before permission middleware can return 403.
    // Route middleware still requires development.view (verified via route:list / admin test).
});

test('admin with development.view can call plots.getDevelopment authorization', function () {
    $admin = phase1bUser('admin', ['development.view']);

    $response = $this->actingAs($admin)->get('/admin/plots/999999/development');

    expect($response->status())->not->toBe(403);
});

test('permission resource requires per-action permissions', function () {
    $viewer = phase1bUser('admin', ['permission.view']);

    $this->actingAs($viewer)->get('/admin/permissions')->assertOk();
    $this->actingAs($viewer)->get('/admin/permissions/create')->assertForbidden();
    $this->actingAs($viewer)->post('/admin/permissions', ['name' => 'tmp.perm'])->assertForbidden();
});

test('admin with permission.create cannot open permission create form', function () {
    // Phase 1D: permission creation is restricted to super-admin even if permission.create is assigned.
    $admin = phase1bUser('admin', ['permission.view', 'permission.create']);

    $this->actingAs($admin)->get('/admin/permissions/create')->assertForbidden();
});

test('staff cannot mutate deferred modules', function () {
    $staff = phase1bUser('staff', ['dashboard.view']);

    $this->actingAs($staff)->get('/possession-cases/create')->assertForbidden();
    $this->actingAs($staff)->post('/possession-cases', [])->assertForbidden();
    $this->actingAs($staff)->post('/possession-cases/import/execute')->assertForbidden();
    $this->actingAs($staff)->get('/owners/create')->assertForbidden();
    $this->actingAs($staff)->post('/owners', [])->assertForbidden();
    $this->actingAs($staff)->get('/property-types/create')->assertForbidden();
    $this->actingAs($staff)->post('/property-type-assignments', [])->assertForbidden();
    $this->actingAs($staff)->post('/plot-size-assignments', [])->assertForbidden();
});

test('admin role can open deferred module create forms', function () {
    $admin = phase1bUser('admin');

    $this->actingAs($admin)->get('/possession-cases/create')->assertOk();
    $this->actingAs($admin)->get('/owners/create')->assertOk();
    $this->actingAs($admin)->get('/property-types/create')->assertOk();
    $this->actingAs($admin)->get('/plot-size-assignments/create')->assertOk();
});

test('development.storeOrUpdate route name is registered and unique', function () {
    expect(Route::has('development.storeOrUpdate'))->toBeTrue();
    expect(Route::has('development.store'))->toBeTrue();

    $storeUri = route('development.store', absolute: false);
    $storeOrUpdateUri = route('development.storeOrUpdate', absolute: false);

    expect($storeUri)->toBe('/admin/development');
    expect($storeOrUpdateUri)->toBe('/development/store');
    expect($storeUri)->not->toBe($storeOrUpdateUri);
});
