<?php

use App\Models\Block;
use App\Models\Plot;
use App\Models\PlotCategoryType;
use App\Models\PlotCoordinate;
use App\Models\Plotsize;
use App\Models\Project;
use App\Models\Street;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    foreach (['plot.view', 'plot.edit'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
});

function coordinateUser(array $permissions): User
{
    $user = User::factory()->create();
    $user->assignRole('admin');
    $user->givePermissionTo($permissions);

    return $user;
}

function coordinatePlot(): Plot
{
    $project = Project::create([
        'project_name' => 'Coordinate Project '.uniqid(),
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
        'category_title' => 'General '.uniqid(),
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

function coordinatePayload(array $overrides = []): array
{
    return array_merge([
        'Easting' => '100.126',
        'Northing' => '200.1',
        'Rotation' => '15.004',
        'UTM_E' => '327464.239',
        'UTM_N' => '3728900.991',
        'latitude' => '33.123456789',
        'longitude' => '73.100000001',
        'remarks' => 'Survey mark',
    ], $overrides);
}

test('plot show displays the coordinate form for an authorized editor', function () {
    $user = coordinateUser(['plot.view', 'plot.edit']);
    $plot = coordinatePlot();

    $this->actingAs($user)
        ->get(route('plots.show', $plot->id))
        ->assertOk()
        ->assertSee('New coordinate entry', false)
        ->assertSee('name="Easting"', false)
        ->assertSee('Save coordinates', false);
});

test('user without plot.view cannot open the plot show page', function () {
    $user = coordinateUser(['plot.edit']);
    $plot = coordinatePlot();

    $this->actingAs($user)
        ->get(route('plots.show', $plot->id))
        ->assertForbidden();
});

test('user without plot.edit cannot save coordinates', function () {
    $user = coordinateUser(['plot.view']);
    $plot = coordinatePlot();

    $this->actingAs($user)
        ->post(route('plots.coordinates.update', $plot), coordinatePayload())
        ->assertForbidden();

    expect(PlotCoordinate::count())->toBe(0);
});

test('authorized user can create and then update the same coordinate row', function () {
    $user = coordinateUser(['plot.view', 'plot.edit']);
    $plot = coordinatePlot();

    $this->actingAs($user)
        ->post(route('plots.coordinates.update', $plot), coordinatePayload(['remarks' => '']))
        ->assertRedirect(route('plots.show', $plot->id));

    $created = PlotCoordinate::where('plot_id', $plot->id)->first();
    expect($created)->not->toBeNull();
    expect(number_format((float) $created->Easting, 2, '.', ''))->toBe('100.13');
    expect(number_format((float) $created->Northing, 2, '.', ''))->toBe('200.10');
    expect(number_format((float) $created->Rotation, 2, '.', ''))->toBe('15.00');
    expect(number_format((float) $created->UTM_E, 2, '.', ''))->toBe('327464.24');
    expect(number_format((float) $created->UTM_N, 2, '.', ''))->toBe('3728900.99');
    expect(number_format((float) $created->latitude, 8, '.', ''))->toBe('33.12345679');
    expect(number_format((float) $created->longitude, 8, '.', ''))->toBe('73.10000000');
    expect($created->remarks)->toBeNull();

    $this->actingAs($user)
        ->post(route('plots.coordinates.update', $plot), coordinatePayload([
            'Easting' => '101',
            'remarks' => 'Updated',
        ]))
        ->assertRedirect(route('plots.show', $plot->id));

    expect(PlotCoordinate::where('plot_id', $plot->id)->count())->toBe(1);
    expect(number_format((float) $created->fresh()->Easting, 2, '.', ''))->toBe('101.00');
    expect($created->fresh()->remarks)->toBe('Updated');
    expect($created->fresh()->id)->toBe($created->id);
});

test('a soft-deleted coordinate record blocks save without restore or insert', function () {
    $user = coordinateUser(['plot.view', 'plot.edit']);
    $plot = coordinatePlot();
    $row = PlotCoordinate::create([
        'plot_id' => $plot->id,
        'Easting' => '1.00',
        'Northing' => '2.00',
        'Rotation' => '3.00',
        'UTM_E' => '4.00',
        'UTM_N' => '5.00',
        'latitude' => '33.00000000',
        'longitude' => '73.00000000',
    ]);
    $row->forceFill(['deleted_at' => now()])->save();

    $this->actingAs($user)
        ->post(route('plots.coordinates.update', $plot), coordinatePayload())
        ->assertRedirect()
        ->assertSessionHas('coordinate_error');

    expect(PlotCoordinate::where('plot_id', $plot->id)->count())->toBe(1);
    expect($row->fresh()->deleted_at)->not->toBeNull();
    expect(number_format((float) $row->fresh()->Easting, 2, '.', ''))->toBe('1.00');
});

test('missing and invalid coordinate values are rejected', function () {
    $user = coordinateUser(['plot.view', 'plot.edit']);
    $plot = coordinatePlot();

    $this->actingAs($user)
        ->from(route('plots.show', $plot->id))
        ->post(route('plots.coordinates.update', $plot), coordinatePayload(['Easting' => '']))
        ->assertSessionHasErrors('Easting');

    $this->actingAs($user)
        ->from(route('plots.show', $plot->id))
        ->post(route('plots.coordinates.update', $plot), coordinatePayload(['latitude' => '91']))
        ->assertSessionHasErrors('latitude');

    $this->actingAs($user)
        ->from(route('plots.show', $plot->id))
        ->post(route('plots.coordinates.update', $plot), coordinatePayload(['longitude' => 'not-a-number']))
        ->assertSessionHasErrors('longitude');

    expect(PlotCoordinate::count())->toBe(0);
});
