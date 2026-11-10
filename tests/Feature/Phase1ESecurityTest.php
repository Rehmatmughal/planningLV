<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    foreach ([
        'user.view',
        'user.create',
        'user.edit',
        'user.delete',
    ] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    foreach (['super-admin', 'admin', 'staff', 'guest'] as $roleName) {
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    }
});

function phase1eUser(string $role, array $permissions = []): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    if ($permissions !== []) {
        $user->givePermissionTo($permissions);
    }

    return $user;
}

test('sole admin cannot be deleted by super-admin', function () {
    $super = phase1eUser('super-admin');
    $soleAdmin = phase1eUser('admin');

    expect(User::role('admin')->count())->toBe(1);

    $this->actingAs($super)
        ->delete(route('admin.users.destroy', $soleAdmin))
        ->assertForbidden();

    expect(User::find($soleAdmin->id))->not->toBeNull();
    expect($soleAdmin->fresh()->hasRole('admin'))->toBeTrue();
    expect(User::role('admin')->count())->toBe(1);
});

test('sole admin cannot be demoted to staff', function () {
    $super = phase1eUser('super-admin');
    $soleAdmin = phase1eUser('admin');

    $this->actingAs($super)
        ->put(route('admin.users.update', $soleAdmin), [
            'name' => $soleAdmin->name,
            'email' => $soleAdmin->email,
            'role' => 'staff',
        ])
        ->assertForbidden();

    expect($soleAdmin->fresh()->hasRole('admin'))->toBeTrue();
    expect($soleAdmin->fresh()->hasRole('staff'))->toBeFalse();
    expect(User::role('admin')->count())->toBe(1);
});

test('sole admin cannot be promoted to super-admin', function () {
    $super = phase1eUser('super-admin');
    $soleAdmin = phase1eUser('admin');

    $this->actingAs($super)
        ->put(route('admin.users.update', $soleAdmin), [
            'name' => $soleAdmin->name,
            'email' => $soleAdmin->email,
            'role' => 'super-admin',
        ])
        ->assertForbidden();

    expect($soleAdmin->fresh()->hasRole('admin'))->toBeTrue();
    expect($soleAdmin->fresh()->hasRole('super-admin'))->toBeFalse();
    expect(User::role('admin')->count())->toBe(1);
});

test('sole super-admin cannot be deleted', function () {
    $super = phase1eUser('super-admin');
    $peer = phase1eUser('super-admin');

    expect(User::role('super-admin')->count())->toBe(2);

    $this->actingAs($super)
        ->put(route('admin.users.update', $peer), [
            'name' => $peer->name,
            'email' => $peer->email,
            'role' => 'admin',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(User::role('super-admin')->count())->toBe(1);

    $this->actingAs($super)
        ->delete(route('admin.users.destroy', $super))
        ->assertForbidden();

    $this->actingAs($peer->fresh())
        ->delete(route('admin.users.destroy', $super))
        ->assertForbidden();

    expect(User::find($super->id))->not->toBeNull();
    expect($super->fresh()->hasRole('super-admin'))->toBeTrue();
    expect(User::role('super-admin')->count())->toBe(1);
});

test('sole super-admin cannot be demoted', function () {
    $super = phase1eUser('super-admin');
    $otherSuper = phase1eUser('super-admin');

    $this->actingAs($super)
        ->put(route('admin.users.update', $otherSuper), [
            'name' => $otherSuper->name,
            'email' => $otherSuper->email,
            'role' => 'admin',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(User::role('super-admin')->count())->toBe(1);

    $this->actingAs($otherSuper->fresh())
        ->put(route('admin.users.update', $super), [
            'name' => $super->name,
            'email' => $super->email,
            'role' => 'admin',
        ])
        ->assertForbidden();

    expect($super->fresh()->hasRole('super-admin'))->toBeTrue();
    expect(User::role('super-admin')->count())->toBe(1);
});

test('with two admins one can be deleted while one remains', function () {
    $super = phase1eUser('super-admin');
    $adminA = phase1eUser('admin');
    $adminB = phase1eUser('admin');

    expect(User::role('admin')->count())->toBe(2);

    $this->actingAs($super)
        ->delete(route('admin.users.destroy', $adminB))
        ->assertRedirect();

    expect(User::find($adminB->id))->toBeNull();
    expect($adminA->fresh()->hasRole('admin'))->toBeTrue();
    expect(User::role('admin')->count())->toBe(1);
});

test('with two admins one can be demoted while one remains', function () {
    $super = phase1eUser('super-admin');
    $adminA = phase1eUser('admin');
    $adminB = phase1eUser('admin');

    $this->actingAs($super)
        ->put(route('admin.users.update', $adminB), [
            'name' => $adminB->name,
            'email' => $adminB->email,
            'role' => 'staff',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($adminB->fresh()->hasRole('staff'))->toBeTrue();
    expect($adminB->fresh()->hasRole('admin'))->toBeFalse();
    expect($adminA->fresh()->hasRole('admin'))->toBeTrue();
    expect(User::role('admin')->count())->toBe(1);
});

test('with two super-admins one can be deleted or demoted while one remains', function () {
    $superA = phase1eUser('super-admin');
    $superB = phase1eUser('super-admin');

    expect(User::role('super-admin')->count())->toBe(2);

    $this->actingAs($superA)
        ->put(route('admin.users.update', $superB), [
            'name' => $superB->name,
            'email' => $superB->email,
            'role' => 'admin',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($superB->fresh()->hasRole('admin'))->toBeTrue();
    expect(User::role('super-admin')->count())->toBe(1);

    $superC = phase1eUser('super-admin');
    expect(User::role('super-admin')->count())->toBe(2);

    $this->actingAs($superA)
        ->delete(route('admin.users.destroy', $superC))
        ->assertRedirect();

    expect(User::find($superC->id))->toBeNull();
    expect($superA->fresh()->hasRole('super-admin'))->toBeTrue();
    expect(User::role('super-admin')->count())->toBe(1);
});

test('ordinary admin cannot manage protected accounts', function () {
    $admin = phase1eUser('admin', ['user.view', 'user.edit', 'user.delete']);
    $superTarget = phase1eUser('super-admin');
    $adminTarget = phase1eUser('admin');

    $this->actingAs($admin)->get(route('admin.users.edit', $superTarget))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.users.edit', $adminTarget))->assertForbidden();
    $this->actingAs($admin)->delete(route('admin.users.destroy', $superTarget))->assertForbidden();
    $this->actingAs($admin)->delete(route('admin.users.destroy', $adminTarget))->assertForbidden();
});

test('ordinary admin cannot assign case or whitespace variants of reserved role names', function () {
    $admin = phase1eUser('admin', ['user.view', 'user.create']);

    Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => ' Admin ', 'guard_name' => 'web']);

    foreach (['SUPER-ADMIN', ' Admin ', 'super-admin', 'admin'] as $variant) {
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Blocked Variant',
            'email' => 'blocked-'.md5($variant).'@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => $variant,
        ])->assertSessionHasErrors('role');
    }

    expect(User::where('email', 'like', 'blocked-%@example.com')->count())->toBe(0);
});

test('existing custom-role assignment still works for ordinary admin', function () {
    $admin = phase1eUser('admin', ['user.view', 'user.create']);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Staff Ok',
        'email' => 'staff-ok-1e@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'staff',
    ])->assertRedirect(route('admin.users.index'));

    $created = User::where('email', 'staff-ok-1e@example.com')->first();
    expect($created)->not->toBeNull();
    expect($created->hasRole('staff'))->toBeTrue();
});

test('own-account profile update does not change role', function () {
    $super = phase1eUser('super-admin');

    $this->actingAs($super)->put(route('admin.users.update', $super), [
        'name' => 'Renamed Super',
        'email' => $super->email,
        'role' => 'admin',
    ])->assertRedirect(route('admin.users.index'));

    $fresh = $super->fresh();
    expect($fresh->name)->toBe('Renamed Super');
    expect($fresh->hasRole('super-admin'))->toBeTrue();
    expect($fresh->hasRole('admin'))->toBeFalse();
});
