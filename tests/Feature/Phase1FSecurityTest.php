<?php

use App\Http\Controllers\AreaVariationController;
use App\Models\Block;
use App\Models\Plot;
use App\Models\PlotCategoryType;
use App\Models\Plotsize;
use App\Models\Project;
use App\Models\Street;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    foreach ([
        'plot.view',
        'development.view',
        'development.edit',
        'development.delete',
        'development.excel',
        'areavariation.create',
        'areavariation.view',
        'user.view',
        'user.delete',
    ] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    foreach (['super-admin', 'admin', 'staff', 'guest'] as $roleName) {
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    }
});

function phase1fUser(string $role, array $permissions = []): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    if ($permissions !== []) {
        $user->givePermissionTo($permissions);
    }

    return $user;
}

function phase1fPlot(): Plot
{
    $project = Project::create([
        'project_name' => 'Phase1F Project '.uniqid(),
        'project_remarks' => null,
    ]);

    $block = Block::create([
        'project_id' => $project->id,
        'block_name' => 'Block A',
        'remarks' => null,
    ]);

    $street = Street::create([
        'project_id' => $project->id,
        'block_id' => $block->id,
        'street_name' => 'Street 1',
        'remarks' => null,
    ]);

    $size = Plotsize::create([
        'project_id' => $project->id,
        'title' => '5 Marla',
        'size_area' => 1,
        'remarks' => null,
    ]);

    $category = PlotCategoryType::create([
        'category_title' => 'General',
        'remarks' => null,
    ]);

    return Plot::create([
        'project_id' => $project->id,
        'block_id' => $block->id,
        'street_id' => $street->id,
        'plot_number' => '1',
        'size_id' => $size->id,
        'category_id' => $category->id,
        'numbering_type' => 'blockwise',
        'remarks' => null,
    ]);
}

test('last super-admin cannot delete own profile', function () {
    $super = phase1fUser('super-admin');
    expect(User::role('super-admin')->count())->toBe(1);

    $this->actingAs($super)->delete(route('profile.destroy'), [
        'password' => 'password',
    ])->assertForbidden();

    expect(User::find($super->id))->not->toBeNull();
    expect($super->fresh()->hasRole('super-admin'))->toBeTrue();
});

test('last admin cannot delete own profile', function () {
    $admin = phase1fUser('admin');
    expect(User::role('admin')->count())->toBe(1);

    $this->actingAs($admin)->delete(route('profile.destroy'), [
        'password' => 'password',
    ])->assertForbidden();

    expect(User::find($admin->id))->not->toBeNull();
    expect($admin->fresh()->hasRole('admin'))->toBeTrue();
});

test('non-last admin can delete own profile', function () {
    $adminA = phase1fUser('admin');
    $adminB = phase1fUser('admin');
    expect(User::role('admin')->count())->toBe(2);

    $this->actingAs($adminB)->delete(route('profile.destroy'), [
        'password' => 'password',
    ])->assertRedirect('/');

    expect(User::find($adminB->id))->toBeNull();
    expect($adminA->fresh()->hasRole('admin'))->toBeTrue();
    expect(User::role('admin')->count())->toBe(1);
});

test('plot sensitive reads require plot.view', function () {
    $plot = phase1fPlot();
    $denied = phase1fUser('staff');
    $allowed = phase1fUser('staff', ['plot.view']);

    foreach ([
        route('plot.print', $plot->id),
        route('getplots', $plot->block_id),
        route('plots.filter'),
        route('googlemap.index', $plot),
    ] as $uri) {
        $this->actingAs($denied)->get($uri)->assertForbidden();
    }

    // Authorized callers must clear permission middleware (may 200/404/500 on incomplete fixtures).
    expect($this->actingAs($allowed)->get(route('plot.print', $plot->id))->status())->not->toBe(403);
    expect($this->actingAs($allowed)->get(route('plots.filter'))->status())->not->toBe(403);
    expect($this->actingAs($allowed)->get(route('googlemap.index', $plot))->status())->not->toBe(403);
});

test('block and street dropdown helpers remain available without plot.view', function () {
    $user = phase1fUser('staff');

    expect($this->actingAs($user)->get(route('get.blocks', 1))->status())->not->toBe(403);
    expect($this->actingAs($user)->get(route('get.streets', 1))->status())->not->toBe(403);
});

test('owners index is restricted to admin and super-admin', function () {
    $staff = phase1fUser('staff');
    $admin = phase1fUser('admin');
    $super = phase1fUser('super-admin');

    $this->actingAs($staff)->get(route('owners.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('owners.index'))->assertOk();
    $this->actingAs($super)->get(route('owners.index'))->assertOk();
});

test('development destroy requires development.delete not only edit', function () {
    $plot = phase1fPlot();
    $editOnly = phase1fUser('admin', ['development.edit']);
    $canDelete = phase1fUser('admin', ['development.delete']);

    $this->actingAs($editOnly)
        ->delete(route('development.destroy', $plot))
        ->assertForbidden();

    expect($this->actingAs($canDelete)->delete(route('development.destroy', $plot))->status())
        ->not->toBe(403);
});

test('development excel export requires development.excel not only view', function () {
    $viewOnly = phase1fUser('admin', ['development.view']);
    $canExcel = phase1fUser('admin', ['development.excel']);

    $this->actingAs($viewOnly)
        ->get(route('development.export-excel'))
        ->assertForbidden();

    $response = $this->actingAs($canExcel)->get(route('development.export-excel'));
    expect($response->getStatusCode())->not->toBe(403);
});

test('area variation http import is super-admin only', function () {
    $creator = phase1fUser('admin', ['areavariation.create']);
    $super = phase1fUser('super-admin');

    $this->actingAs($creator)
        ->post(route('area-variations.import'))
        ->assertForbidden();

    $this->actingAs($creator)
        ->get(route('area-variations.import-csv'))
        ->assertForbidden();

    expect($this->actingAs($super)->post(route('area-variations.import'))->status())
        ->not->toBe(403);
});

test('area variation excel filename sanitizes unsafe characters', function () {
    $controller = new AreaVariationController;
    $method = new \ReflectionMethod($controller, 'safeExcelFilename');
    $method->setAccessible(true);

    $filename = $method->invoke($controller, [
        "proj\"ect\r\n",
        'block/a:b',
        '12;evil',
        "street\\name",
        '2024-01-01',
    ]);

    expect($filename)->toEndWith('.xlsx');
    expect($filename)->not->toContain('"');
    expect($filename)->not->toContain("\r");
    expect($filename)->not->toContain("\n");
    expect($filename)->not->toContain('/');
    expect($filename)->not->toContain('\\');
    expect($filename)->not->toContain(':');
    expect($filename)->not->toContain(';');
});
