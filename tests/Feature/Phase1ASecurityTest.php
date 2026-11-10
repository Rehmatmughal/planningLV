<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
});

test('anonymous users are redirected to login for previously public sensitive routes', function () {
    $uris = [
        '/possession-cases',
        '/possession-cases/report',
        '/property-types',
        '/property-type-assignments',
        '/plot-size-assignments',
    ];

    foreach ($uris as $uri) {
        $this->get($uri)->assertRedirect(route('login'));
    }

    $this->post('/possession-cases/import/execute')->assertRedirect(route('login'));
    $this->post('/property-types')->assertRedirect(route('login'));
    $this->post('/property-type-assignments')->assertRedirect(route('login'));
    $this->post('/plot-size-assignments')->assertRedirect(route('login'));
});

test('public registration routes are disabled', function () {
    expect(Route::has('register'))->toBeFalse();

    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Phase1A User',
        'email' => 'phase1a-register@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
});

test('login remains available', function () {
    $this->get('/login')->assertOk();

    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('phase 1a route names still resolve to the same uris', function () {
    expect(route('possession-cases.index', absolute: false))->toBe('/possession-cases');
    expect(route('possession-cases.report', absolute: false))->toBe('/possession-cases/report');
    expect(route('possession-cases.import.execute', absolute: false))->toBe('/possession-cases/import/execute');
    expect(route('property-types.index', absolute: false))->toBe('/property-types');
    expect(route('property-type-assignments.index', absolute: false))->toBe('/property-type-assignments');
    expect(route('plot-size-assignments.index', absolute: false))->toBe('/plot-size-assignments');
    expect(route('admin.users.create', absolute: false))->toBe('/admin/users/create');
});

test('admin user creation workflow remains available', function () {
    Permission::firstOrCreate(['name' => 'user.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'user.create', 'guard_name' => 'web']);

    $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $adminRole->givePermissionTo(['user.view', 'user.create']);

    $staffRole = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.users.create'))
        ->assertOk();

    $response = $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Created By Admin',
        'email' => 'created-by-admin@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'staff',
    ]);

    $response->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'created-by-admin@example.com',
        'name' => 'Created By Admin',
    ]);

    $created = User::where('email', 'created-by-admin@example.com')->first();
    expect($created)->not->toBeNull();
    expect($created->hasRole('staff'))->toBeTrue();
});
