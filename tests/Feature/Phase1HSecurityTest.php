<?php

use App\Http\Controllers\AreaVariationController;
use App\Http\Controllers\PlotController;
use App\Models\AreaVariation;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    foreach (['areavariation.create'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    foreach (['super-admin', 'admin', 'staff', 'guest'] as $roleName) {
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    }
});

function phase1hUser(string $role, array $permissions = []): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    if ($permissions !== []) {
        $user->givePermissionTo($permissions);
    }

    return $user;
}

test('property-types.show is removed while other property-type routes remain', function () {
    expect(Route::has('property-types.show'))->toBeFalse();
    expect(Route::has('property-types.index'))->toBeTrue();
    expect(Route::has('property-types.create'))->toBeTrue();
    expect(Route::has('property-types.edit'))->toBeTrue();
    expect(Route::has('property-types.store'))->toBeTrue();
    expect(Route::has('property-types.update'))->toBeTrue();
    expect(Route::has('property-types.destroy'))->toBeTrue();

    expect(route('property-types.index', absolute: false))->toBe('/property-types');
    expect(route('property-types.create', absolute: false))->toBe('/property-types/create');
});

test('property-type authorization remains role gated for mutations', function () {
    $staff = phase1hUser('staff');
    $admin = phase1hUser('admin');

    $this->actingAs($staff)->get(route('property-types.create'))->assertForbidden();
    $this->actingAs($admin)->get(route('property-types.create'))->assertOk();
    $this->actingAs($admin)->get(route('property-types.index'))->assertOk();
});

test('area-variations.import-csv names the existing GET importer', function () {
    expect(Route::has('area-variations.import-csv'))->toBeTrue();
    expect(route('area-variations.import-csv', absolute: false))->toBe('/import-area-variations');

    $route = Route::getRoutes()->getByName('area-variations.import-csv');
    expect($route)->not->toBeNull();
    expect($route->methods())->toContain('GET');
    expect($route->getActionName())->toBe(AreaVariationController::class.'@importAreaVariations');
});

test('area-variations.import-csv remains super-admin only and does not import', function () {
    $creator = phase1hUser('admin', ['areavariation.create']);
    $super = phase1hUser('super-admin');
    $message = 'CSV import is available through the Area Variations import form. No data was imported by this request.';

    $this->get(route('area-variations.import-csv'))
        ->assertRedirect(route('login'));

    $this->actingAs($creator)
        ->get(route('area-variations.import-csv'))
        ->assertForbidden();

    expect(AreaVariation::count())->toBe(0);

    $this->actingAs($super)
        ->get(route('area-variations.import-csv'))
        ->assertRedirect(route('area_variations.index'))
        ->assertSessionHas('success', $message);

    expect(AreaVariation::count())->toBe(0);
});

test('post area-variations.import remains registered and distinct', function () {
    expect(Route::has('area-variations.import'))->toBeTrue();
    expect(route('area-variations.import', absolute: false))->toBe('/area-variations/import');

    $post = Route::getRoutes()->getByName('area-variations.import');
    $get = Route::getRoutes()->getByName('area-variations.import-csv');

    expect($post->methods())->toContain('POST');
    expect($get->methods())->toContain('GET');
    expect($post->uri())->not->toBe($get->uri());
});

test('streets.byBlock remains registered unchanged', function () {
    expect(Route::has('streets.byBlock'))->toBeTrue();
    expect(route('streets.byBlock', ['block_id' => 1], absolute: false))
        ->toBe('/streets/by-block/1');
});

test('plot controller show still returns plots.show view', function () {
    $method = new \ReflectionMethod(PlotController::class, 'show');
    $file = file($method->getFileName());
    $body = implode('', array_slice($file, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));

    expect($body)->toContain("view('plots.show'");
    expect($body)->not->toContain("view('plots.shows'");
});
