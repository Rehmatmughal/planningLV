<?php

use App\Models\Block;
use App\Models\Plot;
use App\Models\PlotCategoryType;
use App\Models\PlotSizeAssignment;
use App\Models\Plotsize;
use App\Models\Project;
use App\Models\PropertyType;
use App\Models\Street;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    foreach ([
        'plot.view', 'plot.edit', 'plot.update', 'development.edit', 'lop.edit',
    ] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
});

function plotDataUser(array $permissions): User
{
    $user = User::factory()->create();
    $user->assignRole('admin');
    $user->givePermissionTo($permissions);

    return $user;
}

function plotDataCsv(string $type, array $row): UploadedFile
{
    $headers = [
        'size' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'Size'],
        'development' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'sewer_manholes', 'asphalt_tst', 'overall_status'],
        'lop' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'LOP-Status'],
        'mortgage' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'is_Mortgage'],
        'coordinates' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'Easting', 'Northing', 'Rotation', 'UTM_E', 'UTM_N', 'Latitude', 'Longitude'],
    ];

    $handle = fopen('php://temp', 'r+');
    fputcsv($handle, $headers[$type]);
    fputcsv($handle, $row);
    rewind($handle);
    $contents = stream_get_contents($handle);
    fclose($handle);

    return UploadedFile::fake()->createWithContent($type.'.csv', $contents);
}

function plotDataCsvRows(string $type, array $rows): UploadedFile
{
    $headers = [
        'size' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'Size'],
    ];

    $handle = fopen('php://temp', 'r+');
    fputcsv($handle, $headers[$type]);
    foreach ($rows as $row) {
        fputcsv($handle, $row);
    }
    rewind($handle);
    $contents = stream_get_contents($handle);
    fclose($handle);

    return UploadedFile::fake()->createWithContent($type.'.csv', $contents);
}

function plotDataWorld(): array
{
    $project = Project::create([
        'project_name' => 'Update Project',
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
    $propertyType = PropertyType::create(['name' => 'Residential Plot']);
    $current = Plotsize::create([
        'project_id' => $project->id,
        'title' => '5 Marla',
        'size_area' => 125,
        'remarks' => null,
    ]);
    $proposed = Plotsize::create([
        'project_id' => $project->id,
        'title' => '10 Marla',
        'size_area' => 250,
        'remarks' => null,
    ]);
    foreach ([$current, $proposed] as $size) {
        PlotSizeAssignment::create([
            'project_id' => $project->id,
            'block_id' => $block->id,
            'property_type_id' => $propertyType->id,
            'plotsize_id' => $size->id,
        ]);
    }
    $category = PlotCategoryType::create([
        'category_title' => 'General',
        'remarks' => null,
    ]);
    $plot = Plot::create([
        'project_id' => $project->id,
        'block_id' => $block->id,
        'street_id' => $street->id,
        'property_type_id' => $propertyType->id,
        'plot_number' => '12',
        'size_id' => $current->id,
        'category_id' => $category->id,
        'numbering_type' => 'blockwise',
        'remarks' => null,
    ]);

    return compact('project', 'block', 'street', 'propertyType', 'current', 'proposed', 'plot');
}

function plotDataRow(array $world, string $size = '10 Marla'): array
{
    return [
        $world['project']->project_name,
        $world['block']->block_name,
        $world['street']->street_name,
        $world['plot']->plot_number,
        $world['propertyType']->name,
        'blockwise',
        $size,
    ];
}

test('guests and read-only users cannot open the plot data update system', function () {
    $this->get(route('plot-data-updates.index'))->assertRedirect(route('login'));

    $reader = plotDataUser(['plot.view']);
    $this->actingAs($reader)->get(route('plot-data-updates.index'))->assertForbidden();
    $this->actingAs($reader)->post(route('plot-data-updates.preview'), [
        'type' => 'size',
    ])->assertForbidden();
    $this->actingAs($reader)->get(route('plots.index'))->assertOk()->assertDontSee('Plot Data Update System');
});

test('an authorized user sees the page, templates, and the individual coordinate link', function () {
    $user = plotDataUser(['plot.view', 'plot.edit']);

    $this->actingAs($user)
        ->get(route('plot-data-updates.index'))
        ->assertOk()
        ->assertSee('Plot Data Update System')
        ->assertSee('Individual Plot Coordinate Update')
        ->assertSee(route('plots.index'), false)
        ->assertSee('Project, Block, Street, Plot No, Property Type, numbering_type, Size')
        ->assertDontSee('sewer_manholes')
        ->assertDontSee('value="development"', false);

    $this->actingAs($user)
        ->get(route('plot-data-updates.template', 'size'))
        ->assertOk()
        ->assertHeader('content-disposition');

    $this->actingAs(plotDataUser(['development.edit']))
        ->get(route('plot-data-updates.template', 'size'))
        ->assertForbidden();
});

test('upload must be a csv and a client path is ignored', function () {
    $user = plotDataUser(['plot.edit']);

    $this->actingAs($user)
        ->post(route('plot-data-updates.preview'), ['type' => 'size'])
        ->assertSessionHasErrors('file');

    $this->actingAs($user)
        ->post(route('plot-data-updates.preview'), [
            'type' => 'size',
            'file' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
            'source_path' => 'D:\\secret\\sentinel-not-a-real-path.csv',
        ])
        ->assertSessionHasErrors('file')
        ->assertDontSee('sentinel-not-a-real-path');
});

test('preview uses the selected category and shows match results', function () {
    $world = plotDataWorld();
    $user = plotDataUser(['plot.edit', 'development.edit', 'lop.edit']);

    $this->actingAs($user)
        ->post(route('plot-data-updates.preview'), [
            'type' => 'size',
            'file' => plotDataCsv('size', plotDataRow($world)),
            'preview' => 'C:\\Windows\\win.ini',
        ])
        ->assertRedirect(route('plot-data-updates.index'));

    $this->actingAs($user)
        ->get(route('plot-data-updates.index'))
        ->assertOk()
        ->assertSee('READY')
        ->assertSee((string) $world['plot']->plot_number)
        ->assertSee((string) $world['proposed']->id)
        ->assertSee('Proposed values')
        ->assertDontSee('.meta.json')
        ->assertDontSee('win.ini')
        ->assertDontSee('app/private')
        ->assertDontSee('app\\private');

    expect($world['plot']->fresh()->size_id)->toBe($world['current']->id);

    foreach ([
        'development' => ['Missing', 'Block A', 'Street 1', '9', 'Residential Plot', 'blockwise', 'yes', 'yes', 'developed'],
        'lop' => ['Missing', 'Block A', 'Street 1', '9', 'Residential Plot', 'blockwise', 'lop'],
        'mortgage' => ['Missing', 'Block A', 'Street 1', '9', 'Residential Plot', 'blockwise', 'yes'],
        'coordinates' => ['Missing', 'Block A', 'Street 1', '9', 'Residential Plot', 'blockwise', '1', '2', '3', '4', '5', '33', '73'],
    ] as $type => $row) {
        $this->actingAs($user)
            ->post(route('plot-data-updates.preview'), [
                'type' => $type,
                'file' => plotDataCsv($type, $row),
            ])
            ->assertRedirect(route('plot-data-updates.index'));

        $this->actingAs($user)
            ->get(route('plot-data-updates.index'))
            ->assertOk()
            ->assertSee('PROJECT_NOT_FOUND')
            ->assertSee($type === 'coordinates' ? 'Plot Coordinates' : ($type === 'lop' ? 'LOP Status' : ($type === 'mortgage' ? 'Mortgage Status' : 'Development')));
    }
});

test('only ready rows can be approved and apply waits for confirmation', function () {
    $world = plotDataWorld();
    $user = plotDataUser(['plot.edit']);

    $this->actingAs($user)->post(route('plot-data-updates.preview'), [
        'type' => 'size',
        'file' => plotDataCsv('size', plotDataRow($world, 'Missing Size')),
    ]);

    $this->actingAs($user)->post(route('plot-data-updates.approve'), [
        'rows' => [2],
    ])->assertRedirect()->assertSessionHas('plot_update_error');

    expect($world['plot']->fresh()->size_id)->toBe($world['current']->id);

    $this->actingAs($user)->post(route('plot-data-updates.preview'), [
        'type' => 'size',
        'file' => plotDataCsv('size', plotDataRow($world)),
    ]);

    $this->actingAs($user)->post(route('plot-data-updates.apply'), [
        'confirm' => '1',
        'preview' => '../.env',
        'rows' => [2],
    ])->assertSessionHas('plot_update_error');

    expect($world['plot']->fresh()->size_id)->toBe($world['current']->id);

    $this->actingAs($user)->post(route('plot-data-updates.approve'), [
        'approve_all' => '1',
    ])->assertRedirect()->assertSessionHas('plot_update_success');

    $this->actingAs($user)->post(route('plot-data-updates.apply'), [])
        ->assertSessionHasErrors('confirm');

    $this->actingAs($user)->post(route('plot-data-updates.apply'), [
        'confirm' => '1',
    ])->assertRedirect()->assertSessionHas('plot_update_success');

    expect($world['plot']->fresh()->size_id)->toBe($world['proposed']->id);
});

test('another user cannot apply a preview and a changed file or metadata is rejected', function () {
    $world = plotDataWorld();
    $owner = plotDataUser(['plot.edit']);
    $other = plotDataUser(['plot.edit']);

    $this->actingAs($owner)->post(route('plot-data-updates.preview'), [
        'type' => 'size',
        'file' => plotDataCsv('size', plotDataRow($world)),
    ])->assertRedirect();

    $this->actingAs($other)->post(route('plot-data-updates.approve'), [
        'approve_all' => '1',
        'token' => 'stolen',
        'preview' => storage_path('app/private/plot-data-updates'),
    ])->assertForbidden();

    $this->actingAs($other)->post(route('plot-data-updates.apply'), [
        'confirm' => '1',
    ])->assertForbidden();

    expect($world['plot']->fresh()->size_id)->toBe($world['current']->id);

    $directory = session('plot_data_update.directory');
    $sourcePath = storage_path('app/private/'.$directory.'/source.csv');
    File::append($sourcePath, 'changed');
    expect(hash_file('sha256', $sourcePath))->not->toBe(session('plot_data_update.source_sha256'));

    $this->actingAs($owner)->post(route('plot-data-updates.approve'), [
        'approve_all' => '1',
    ])->assertForbidden();

    expect($world['plot']->fresh()->size_id)->toBe($world['current']->id);

    $this->actingAs($owner)->post(route('plot-data-updates.preview'), [
        'type' => 'size',
        'file' => plotDataCsv('size', plotDataRow($world)),
    ])->assertRedirect();

    $this->actingAs($owner)->post(route('plot-data-updates.approve'), [
        'approve_all' => '1',
    ])->assertRedirect()->assertSessionHas('plot_update_success');

    $metaPath = storage_path('app/private/'.session('plot_data_update.directory').'/preview.csv.meta.json');
    $decoded = json_decode(File::get($metaPath), true);
    $decoded['type'] = 'development';
    File::put($metaPath, json_encode($decoded));

    $this->actingAs($owner)->post(route('plot-data-updates.apply'), [
        'confirm' => '1',
        'file' => 'C:\\Windows\\win.ini',
    ])->assertForbidden();

    expect($world['plot']->fresh()->size_id)->toBe($world['current']->id);
});

test('preview reports are paginated past 300 rows and the full csv can be downloaded', function () {
    $this->get(route('plot-data-updates.download'))->assertRedirect(route('login'));

    $user = plotDataUser(['plot.edit']);
    $rows = [];
    for ($i = 1; $i <= 301; $i++) {
        $rows[] = ['Missing Project', 'Block A', 'Street 1', sprintf('PG%04d', $i), 'Residential Plot', 'blockwise', '10 Marla'];
    }

    $this->actingAs($user)->post(route('plot-data-updates.preview'), [
        'type' => 'size',
        'file' => plotDataCsvRows('size', $rows),
    ])->assertRedirect();

    $previewPath = storage_path('app/private/'.session('plot_data_update.directory').'/preview.csv');
    $hashBefore = hash_file('sha256', $previewPath);

    $this->actingAs($user)
        ->get(route('plot-data-updates.index', ['page' => 1]))
        ->assertOk()
        ->assertSee('Page 1 of 7')
        ->assertSee('301 records')
        ->assertSee('PROJECT_NOT_FOUND 301')
        ->assertSee('PG0001')
        ->assertDontSee('PG0301')
        ->assertSee('Next')
        ->assertSee(route('plot-data-updates.index', ['page' => 2]), false);

    $this->actingAs($user)
        ->get(route('plot-data-updates.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Page 2 of 7')
        ->assertSee('PG0051')
        ->assertSee('Previous')
        ->assertSee('Next')
        ->assertDontSee('PG0001')
        ->assertDontSee('PG0301');

    $this->actingAs($user)
        ->get(route('plot-data-updates.index', ['page' => 7]))
        ->assertOk()
        ->assertSee('Page 7 of 7')
        ->assertSee('PG0301')
        ->assertSee('Previous')
        ->assertDontSee('PG0001');

    $download = $this->actingAs($user)
        ->get(route('plot-data-updates.download', ['preview' => 'C:\\Windows\\win.ini']));

    $download->assertOk();
    $download->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($download->headers->get('content-disposition'))->toContain('size-preview-');
    $lines = preg_split('/\r\n|\n|\r/', trim($download->streamedContent()));
    expect($lines)->toHaveCount(302);
    expect($download->streamedContent())->toContain('PG0001')->toContain('PG0301')
        ->toContain('Plot ID')->toContain('Old Values JSON')->toContain('Proposed Values JSON')
        ->toContain('Approve');
    expect(hash_file('sha256', $previewPath))->toBe($hashBefore);

    $this->actingAs(plotDataUser(['plot.edit']))
        ->get(route('plot-data-updates.download'))
        ->assertForbidden();
    $this->actingAs(plotDataUser(['plot.view']))
        ->get(route('plot-data-updates.download'))
        ->assertForbidden();
});

test('approvals persist across pages and approve all covers every ready row', function () {
    $world = plotDataWorld();
    $second = Plot::create([
        'project_id' => $world['plot']->project_id,
        'block_id' => $world['plot']->block_id,
        'street_id' => $world['plot']->street_id,
        'property_type_id' => $world['plot']->property_type_id,
        'plot_number' => '99',
        'size_id' => $world['current']->id,
        'category_id' => $world['plot']->category_id,
        'numbering_type' => 'blockwise',
        'remarks' => null,
    ]);
    $user = plotDataUser(['plot.edit']);
    $rows = [plotDataRow($world)];
    for ($i = 1; $i <= 49; $i++) {
        $rows[] = ['Missing', 'Block A', 'Street 1', 'F'.$i, 'Residential Plot', 'blockwise', '10 Marla'];
    }
    $rows[] = [
        $world['project']->project_name,
        $world['block']->block_name,
        $world['street']->street_name,
        '99',
        $world['propertyType']->name,
        'blockwise',
        '10 Marla',
    ];

    $this->actingAs($user)->post(route('plot-data-updates.preview'), [
        'type' => 'size',
        'file' => plotDataCsvRows('size', $rows),
    ])->assertRedirect();

    $this->actingAs($user)->post(route('plot-data-updates.approve'), [
        'page' => 1,
        'rows' => [3],
    ])->assertSessionHas('plot_update_error');

    $this->actingAs($user)->post(route('plot-data-updates.approve'), [
        'page' => 1,
        'rows' => [2],
    ])->assertRedirect(route('plot-data-updates.index', ['page' => 1]));

    $this->actingAs($user)
        ->get(route('plot-data-updates.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Page 2 of 2')
        ->assertSee('99')
        ->assertSee('1 READY row(s) are approved')
        ->assertDontSee('id="row-2"', false);

    $this->actingAs($user)
        ->get(route('plot-data-updates.index', ['page' => 1]))
        ->assertOk()
        ->assertSee('id="row-2"', false)
        ->assertSee('checked', false);

    $this->actingAs($user)->post(route('plot-data-updates.approve'), [
        'page' => 2,
        'rows' => [52],
    ])->assertSessionHas('plot_update_success');

    expect(session('plot_data_update.approved_rows'))->toEqual(['2', '52']);

    $previewPath = storage_path('app/private/'.session('plot_data_update.directory').'/preview.csv');
    $beforeDownload = File::get($previewPath);

    $this->actingAs($user)->get(route('plot-data-updates.download'))->assertOk();
    expect(File::get($previewPath))->toBe($beforeDownload);
    expect(session('plot_data_update.approved_rows'))->toEqual(['2', '52']);

    $this->actingAs($user)->post(route('plot-data-updates.apply'), [
        'confirm' => '1',
    ])->assertSessionHas('plot_update_success');

    expect($world['plot']->fresh()->size_id)->toBe($world['proposed']->id);
    expect($second->fresh()->size_id)->toBe($world['proposed']->id);

    $this->actingAs($user)->post(route('plot-data-updates.preview'), [
        'type' => 'size',
        'file' => plotDataCsvRows('size', $rows),
    ]);
    $this->actingAs($user)->post(route('plot-data-updates.approve'), [
        'approve_all' => '1',
        'page' => 1,
    ])->assertSessionHas('plot_update_success', '2 READY row(s) marked for approval. Review the confirmation before applying.');

    $this->actingAs($user)->post(route('plot-data-updates.apply'), [
        'confirm' => '1',
    ])->assertSessionHas('plot_update_success', 'Approved records updated successfully: 2.');
});
