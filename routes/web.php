<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\AdminDashboardController;

// copy from other project
// 2nd project table
use App\Http\Controllers\AreaVariationController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevelopmentStatusController;
// use App\Http\Controllers\LopStatusController;
use App\Http\Controllers\MortgageStatusController;
use App\Http\Controllers\PlotController;
use App\Http\Controllers\PlotCoordinateController;
use App\Http\Controllers\PlotDataUpdateController;
use App\Http\Controllers\PossessionStatusController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\StreetController;
use App\Http\Controllers\PlotsizeController;
use App\Http\Controllers\PlotCategoryTypeController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\PossessionCaseController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PlotSizeAssignmentController;
use App\Http\Controllers\PropertyTypeController;
// use App\Http\Controllers\PropertyTypeController;
use App\Http\Controllers\PropertyTypeAssignmentController;
// use App\Models\PlotCategoryType;
use App\Http\Controllers\LopMortgageStatusController;
use App\Http\Controllers\Admin\DatabaseBackupController;



require __DIR__.'/auth.php';

// new setting of routes -- Start --

Route::middleware('auth')->group(function () {
    
    // Database Backup routes
    Route::prefix('admin/database-backups') ->name('admin.database-backups.')->group(function () {
        Route::get('/', [DatabaseBackupController::class, 'index'])->middleware('permission:database-backup.view')->name('index');
        Route::post('/create', [DatabaseBackupController::class, 'create'])->middleware('permission:database-backup.create')->name('create');
        Route::get('/download/{filename}', [DatabaseBackupController::class, 'download'])->where('filename', '[A-Za-z0-9_.-]+')->middleware('permission:database-backup.download')->name('download');
    });

    Route::middleware('permission:plot.edit|plot.update|development.edit|lop.edit')
        ->prefix('admin/plot-data-updates')
        ->name('plot-data-updates.')
        ->group(function () {
            Route::get('/', [PlotDataUpdateController::class, 'index'])->name('index');
            Route::get('/download', [PlotDataUpdateController::class, 'download'])->name('download');
            Route::get('/template/{type}', [PlotDataUpdateController::class, 'template'])->name('template');
            Route::post('/preview', [PlotDataUpdateController::class, 'preview'])->name('preview');
            Route::post('/approve', [PlotDataUpdateController::class, 'approve'])->name('approve');
            Route::post('/apply', [PlotDataUpdateController::class, 'apply'])->name('apply');
        });

    Route::get('/', [DashboardController::class, 'index'])->name('Home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // profile routes -- start --
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // profile routes -- end --

    // activity routes -- start --
    // Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity.logs');
    // Route::get('/activity-logs-export', [ActivityLogController::class, 'export'])->name('activity.logs.export');
    
    // activity routes -- start --
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->middleware('permission:activity.view')->name('activity.logs');
    Route::get('/activity-logs-export', [ActivityLogController::class, 'export'])->middleware('permission:activity.view')->name('activity.logs.export');
    // activity routes -- end --

    // activity routes -- end --

    Route::middleware('permission:user.view')->prefix('admin')->name('admin.')->group(function () {

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->middleware('permission:user.create')->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->middleware('permission:user.create')->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:user.edit')->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:user.edit')->name('users.update');
        // for password change

    });

    // Route::middleware('permission:role.view')->prefix('admin')->name('admin.')->group(function () {
    //     Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    //     Route::get('/roles/create', [RoleController::class, 'create'])->middleware('permission:role.create')->name('roles.create');
    //     Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:role.store')->name('roles.store');
    //     Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:role.edit')->name('roles.edit');
    //     Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:role.delete')->name('roles.destroy');
        
    // });
    Route::middleware('permission:project.view')->prefix('admin')->group(function () {
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/projects/create', [ProjectController::class, 'create'])->middleware('permission:project.create')->name('projects.create');
        Route::post('/projects', [ProjectController::class, 'store'])->middleware('permission:project.create')->name('projects.store');
        Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->middleware('permission:project.edit')->name('projects.edit');
        Route::put('/projects/{project}', [ProjectController::class, 'update'])->middleware('permission:project.update')->name('projects.update');
        Route::delete('/projects/{project}',[ProjectController::class, 'destroy'])->middleware('permission:project.delete')->name('projects.destroy');
    });

    Route::middleware(['auth','permission:block.view'])->prefix('admin')->group(function () {
        Route::get('/blocks', [BlockController::class, 'index'])->name('blocks.index');
        Route::get('/blocks/create', [BlockController::class, 'create'])->middleware('permission:block.create')->name('blocks.create');    
        Route::post('/blocks', [BlockController::class, 'store'])->middleware('permission:block.create')->name('blocks.store');
        Route::get('/blocks/{block}/edit', [BlockController::class, 'edit'])->middleware('permission:block.edit')->name('blocks.edit');
        Route::put('/blocks/{block}', [BlockController::class, 'update'])->middleware('permission:block.update')->name('blocks.update');
        Route::delete('/blocks/{block}',[BlockController::class, 'destroy'])->middleware('permission:block.delete')->name('blocks.destroy');
        Route::get('/projects/{project}/blocks', [BlockController::class, 'index'])->middleware('permission:block.view')->name('projects.blocks.index');
    });

    Route::middleware('permission:plot.view')->prefix('admin')->group(function () {
        Route::get('/blocks/{block}/plots/export', [PlotController::class, 'exportBlockPlots'])->middleware('permission:plot.excel')->name('blocks.plots.export');
        Route::get('/streets/{street}/plots', [PlotController::class, 'indexByStreet'])->middleware('permission:plot.view')->name('streets.plots.index');
        Route::get('/plot/{id}', [PlotController::class, 'show'])->middleware('permission:plot.view')->name('plots.show');
        Route::get('/plots', [PlotController::class, 'index'])->name('plots.index');
        Route::get('/plots/export-excel', [PlotController::class, 'exportExcel'])->middleware('permission:plot.excel')->name('plots.export-excel');
        Route::get('/plots/create', [plotController::class, 'create'])->middleware('permission:plot.create')->name('plots.create');    
        Route::post('/plots', [PlotController::class, 'store'])->middleware('permission:plot.create')->name('plots.store');
        Route::post('/plots/{plot}/coordinates', [PlotCoordinateController::class, 'update'])->middleware('permission:plot.edit')->name('plots.coordinates.update');
        Route::get('/plots/{plot}/edit', [PlotController::class, 'edit'])->middleware('permission:plot.edit')->name('plots.edit');
        Route::put('/plots/{plot}', [PlotController::class, 'update'])->middleware('permission:plot.update')->name('plots.update');
        Route::delete('/plots/{plot}',[PlotController::class, 'destroy'])->middleware('permission:plot.delete')->name('plots.destroy');
        Route::get('/plots/deleted', [PlotController::class, 'deleted'])->middleware('permission:plot.trashview')->name('plots.deleted');
        Route::get('/plots/{id}/deleted-view', [PlotController::class, 'deletedView'])->middleware('permission:plot.trashview')->name('plots.deleted.view');
        Route::put('/plots/{id}/restore', [PlotController::class, 'restore'])->middleware('permission:plot.restore')->name('plots.restore');
        Route::delete('/plots/{id}/force-delete', [PlotController::class, 'forceDelete'])->middleware('permission:plot.force-delete')->name('plots.forceDelete');
        Route::get('/get-assigned-sizes/{project_id}/{block_id}/{property_type_id}',[PlotController::class, 'getAssignedSizes'])->name('plots.assigned-sizes');
    });

    Route::middleware(['auth'])->prefix('admin')->group(function () {
        Route::get('/lop-mortgage', [LopMortgageStatusController::class, 'index'])->middleware('permission:lop.view')->name('lop-mortgage.index');
        Route::get('/lop-mortgage/create', [LopMortgageStatusController::class, 'create'])->middleware('permission:lop.create')->name('lop-mortgage.create');
        Route::get('/lop-mortgage/search-plots', [LopMortgageStatusController::class, 'searchPlots'])->middleware('permission:lop.create')->name('lop-mortgage.search-plots');        
        Route::post('/lop-mortgage', [LopMortgageStatusController::class, 'store'])->middleware('permission:lop.create')->name('lop-mortgage.store');
        Route::get('/lop-mortgage/{plot}/edit', [LopMortgageStatusController::class, 'edit'])->middleware('permission:lop.edit')->name('lop-mortgage.edit');
        Route::put('/lop-mortgage/{plot}', [LopMortgageStatusController::class, 'update'])->middleware('permission:lop.edit')->name('lop-mortgage.update');
        Route::delete('/lop-mortgage/{plot}', [LopMortgageStatusController::class, 'destroy'])->middleware('permission:lop.delete')->name('lop-mortgage.destroy');
        Route::get('/lop-mortgage/export-excel', [LopMortgageStatusController::class, 'exportExcel'])->middleware('permission:lop.excel')->name('lop-mortgage.export-excel');
    });

    Route::middleware(['auth'])->prefix('admin')->group(function () {
        Route::get('/development', [DevelopmentStatusController::class, 'index'])->middleware('permission:development.view')->name('development.index');
        Route::get('/development/create', [DevelopmentStatusController::class, 'create'])->middleware('permission:development.create')->name('development.create');
        Route::get('/development/search-plots', [DevelopmentStatusController::class, 'searchPlots'])->middleware('permission:development.create')->name('development.search-plots');
        Route::post('/development', [DevelopmentStatusController::class, 'store'])->middleware('permission:development.create')->name('development.store');
        Route::get('/development/export-excel', [DevelopmentStatusController::class, 'exportExcel'])->middleware('permission:development.excel')->name('development.export-excel');
        Route::get('/development/{plot}/edit', [DevelopmentStatusController::class, 'edit'])->middleware('permission:development.edit')->name('development.edit');
        Route::put('/development/{plot}', [DevelopmentStatusController::class, 'update'])->middleware('permission:development.edit')->name('development.update');
        Route::delete('/development/{plot}', [DevelopmentStatusController::class, 'destroy'])->middleware('permission:development.delete')->name('development.destroy');
    });

    // Phase 1B: possession-case mutations temporarily limited to admin|super-admin.
    Route::middleware('role:admin|super-admin')->group(function () {
        Route::patch('possession-cases/{possessionCase}/status', [PossessionCaseController::class, 'updateStatus'])->name('possession-cases.update-status');
        Route::post('possession-cases/{possessionCase}/cancel', [PossessionCaseController::class, 'cancel'])->name('possession-cases.cancel');
    });
    // route for auto possession no
    Route::get('/possession-cases/ajax/possession-preview/{plotId}', [PossessionCaseController::class, 'getPossessionPreview'])->name('possession-cases.ajax.possession-preview');

    // Phase 1F: owner index PII restricted to admin|super-admin (mutations already gated).
    Route::middleware('role:admin|super-admin')->group(function () {
        Route::get('/owners', [OwnerController::class, 'index'])->name('owners.index');
        Route::post('/owners/import', [OwnerController::class, 'import'])->name('owners.import');
        Route::get('/owners/find-by-cnic', [OwnerController::class, 'findByCnic'])->name('owners.findByCnic');
        Route::get('/owners/create', [OwnerController::class, 'create'])->name('owners.create');
        Route::post('/owners', [OwnerController::class, 'store'])->name('owners.store');
        Route::get('/owners/{owner}/edit', [OwnerController::class, 'edit'])->name('owners.edit');
        Route::put('/owners/{owner}', [OwnerController::class, 'update'])->name('owners.update');
        Route::patch('/owners/{owner}', [OwnerController::class, 'update']);
        Route::delete('/owners/{owner}', [OwnerController::class, 'destroy'])->name('owners.destroy');
    });

});


//

Route::middleware(['auth','role:admin|super-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/admindashboard', [AdminDashboardController::class, 'index'])->name('admin.index');
});

Route::middleware(['auth','permission:areavariation.view'])->prefix('admin')->group(function () {
    Route::get('/area-variations/createnew/{plot_id}', [AreaVariationController::class, 'createnew'])->middleware('permission:areavariation.create')->name('area_variations.createnew');
});

    // AJAX endpoints (controller methods described below)
// Route::middleware(['auth','permission:areavariation.view'])->prefix('admin')->group(function () {
Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::post('/plots/{plot}/lop', [PlotController::class, 'updateLop'])->middleware('permission:lop.edit')->name('plots.updateLop');
    Route::get('/plots/{plot}/lop', [PlotController::class, 'getLop'])->middleware('permission:lop.view')->name('plots.getLop');

});

// Route::middleware(['auth'])->prefix('admin')->group(function () {
Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::post('/plots/{plot}/development', [PlotController::class, 'updateDevelopment'])->middleware('permission:development.edit')->name('plots.updateDevelopment');
    Route::get('/plots/{plot}/development', [PlotController::class, 'getDevelopment'])->middleware('permission:development.view')->name('plots.getDevelopment');
});

// street controller resource into auth system
Route::middleware(['auth','permission:street.view'])->prefix('admin')->group(function () {
    Route::get('/streets', [StreetController::class, 'index'])->name('streets.index');
    // for special streets index
    Route::get('/blocks/{block}/streets', [StreetController::class, 'index'])->name('blocks.streets.index');
    Route::get('/streets/create', [StreetController::class, 'create'])->middleware('permission:street.create')->name('streets.create');    
    Route::post('/streets', [StreetController::class, 'store'])->middleware('permission:street.create')->name('streets.store');
    Route::get('/streets/{street}/edit', [StreetController::class, 'edit'])->middleware('permission:street.edit')->name('streets.edit');
    Route::put('/streets/{street}', [StreetController::class, 'update'])->middleware('permission:street.update')->name('streets.update');
    Route::delete('/streets/{street}',[streetController::class, 'destroy'])->middleware('permission:street.delete')->name('streets.destroy');
});
// size routes resource into authsystem
Route::middleware(['auth','permission:size.view'])->prefix('admin')->group(function () { 
    Route::get('/sizes', [PlotsizeController::class, 'index'])->name('sizes.index');
    Route::get('/sizes/create', [PlotsizeController::class, 'create'])->middleware('permission:size.create')->name('sizes.create');    
    Route::post('/ssizes', [PlotsizeController::class, 'store'])->middleware('permission:size.create')->name('sizes.store');
    Route::get('/sizes/{size}/edit', [PlotsizeController::class, 'edit'])->middleware('permission:size.edit')->name('sizes.edit');
    Route::put('/sizes/{size}', [PlotsizeController::class, 'update'])->middleware('permission:size.update')->name('sizes.update');
    Route::delete('/sizes/{size}',[PlotsizeController::class, 'destroy'])->middleware('permission:size.delete')->name('sizes.destroy');
    // Trash / Deleted Sizes
    Route::get('sizes-trash', [PlotsizeController::class, 'trash'])->middleware('permission:size.trashview')->name('sizes.trash');
    // Restore Deleted Size
    Route::post('sizes/{id}/restore', [PlotsizeController::class, 'restore'])->middleware('permission:size.trashrestore')->name('sizes.restore');
    Route::delete('/sizes/{id}/force-delete', [PlotsizeController::class, 'forceDelete'])->middleware('permission:size.delete')->name('sizes.forceDelete');
});

Route::middleware(['auth'])->group(function () {

    // Phase 1B: categories — existing category.* permissions
    Route::get('/categories', [PlotCategoryTypeController::class, 'index'])->middleware('permission:category.view')->name('categories.index');
    Route::get('/categories/create', [PlotCategoryTypeController::class, 'create'])->middleware('permission:category.create')->name('categories.create');
    Route::post('/categories', [PlotCategoryTypeController::class, 'store'])->middleware('permission:category.create')->name('categories.store');
    Route::get('/categories/{category}', [PlotCategoryTypeController::class, 'show'])->middleware('permission:category.view')->name('categories.show');
    Route::get('/categories/{category}/edit', [PlotCategoryTypeController::class, 'edit'])->middleware('permission:category.edit')->name('categories.edit');
    Route::put('/categories/{category}', [PlotCategoryTypeController::class, 'update'])->middleware('permission:category.edit')->name('categories.update');
    Route::patch('/categories/{category}', [PlotCategoryTypeController::class, 'update'])->middleware('permission:category.edit');
    Route::delete('/categories/{category}', [PlotCategoryTypeController::class, 'destroy'])->middleware('permission:category.delete')->name('categories.destroy');

    // new check 
    // Route::get('/',[BlockController::class,'showBlocks'])->name('home');
    Route::get('/add-block', [BlockController::class, 'addBlock'])->middleware('permission:block.create')->name('addblock');
    Route::get('/blocks/createpsproject/{project_id?}', [BlockController::class, 'createpsproject'])->middleware('permission:block.create')->name('blocks.createpsproject');
    Route::post('/save-block', [BlockController::class, 'saveBlock'])->middleware('permission:block.create')->name('saveblock');
    // for blockwise plot list
    // Phase 1F: plot-sensitive reads require plot.view.
    Route::get('/get-plots/{block_id}', [PlotController::class, 'blockwise'])->middleware('permission:plot.view')->name('getplots');
    // plot detail print route 
    Route::get('/plot/{id}/print', [PlotController::class, 'print'])->middleware('permission:plot.view')->name('plot.print');
    // plot coordinate 
    Route::get('/plot/{plot}/googlemap', [PlotController::class, 'getMap'])->middleware('permission:plot.view')->name('googlemap.index');    
    // new store routes
    Route::get('/area-variations/create/{plot}', [AreaVariationController::class, 'create'])
        ->middleware('permission:areavariation.create')
        ->name('area_variations.create');

    // new routes
    // Route::post('/area-variations/{plot}/{area?}', [AreaVariationController::class, 'store'])->name('area_variations.store');
        
    // for excel download areavariation
    Route::get('/area-variation/{id}/excel', [AreaVariationController::class, 'exportExcel'])
        ->middleware('permission:areavariation.view')
        ->name('area_variations.excel');
    // Optionally: Route::get('/plots/{plot}/area-variations', [AreaVariationController::class,'index']);

    // new ajax -- END --

    // Ajax dependent dropdowns
    Route::get('/get-blocks/{project_id}', [PlotController::class, 'getBlocks'])->name('get.blocks');
    // Route::get('/get-sizes/{project_id}', [PlotController::class, 'getSizes'])->name('get.sizes');
    Route::get('/get-streets/{block_id}', [PlotController::class, 'getStreets'])->name('get.streets');
    // for preselect project name
    
    // Phase 1B: rename duplicate development.store; allow create|edit for storeOrUpdate.
    Route::post('/development/store', [DevelopmentStatusController::class, 'storeOrUpdate'])
        ->middleware('permission:development.create|development.edit')
        ->name('development.storeOrUpdate');
    // m b delete lop.store route
    // Route::post('/lop/store', [LopStatusController::class, 'storeOrUpdate'])->name('lop.store');
    // Phase 1B temporary: mortgage.* missing from DB — restrict by role.
    Route::post('/mortgage/store', [MortgageStatusController::class, 'storeOrUpdate'])
        ->middleware('role:admin|super-admin')
        ->name('mortgage.store');
    Route::post('/possession/store', [PossessionStatusController::class, 'storeOrUpdate'])
        ->middleware('role:admin|super-admin')
        ->name('possession.store');
    // new

    // Phase 1B: area variations — existing areavariation.* permissions
    Route::get('/area-variations', [AreaVariationController::class, 'index'])->middleware('permission:areavariation.view')->name('area_variations.index');
    Route::get('/area-variations/{id}/edit', [AreaVariationController::class, 'edit'])->middleware('permission:areavariation.edit')->name('area_variations.edit');
    Route::post('/area-variations', [AreaVariationController::class, 'store'])->middleware('permission:areavariation.create')->name('area_variations.store');
    Route::put('/area-variations/{id}', [AreaVariationController::class, 'update'])->middleware('permission:areavariation.edit')->name('area_variations.update');
    // AV destroy: no areavariation.delete in DB — super-admin only this phase.
    Route::delete('/area-variations/{id}', [AreaVariationController::class, 'destroy'])->middleware('role:super-admin')->name('area_variations.destroy');
    Route::get('/area-variations/{id}/print', [AreaVariationController::class, 'print'])->middleware('permission:areavariation.view')->name('area_variations.print');
    Route::post('/area-variations/{id}/verify', [AreaVariationController::class, 'verify'])->middleware('permission:areavariation.verify')->name('area_variations.verify');
    Route::post('/area-variations/{id}/mark-printed', [AreaVariationController::class, 'markAsPrinted'])->middleware('permission:areavariation.markprinted')->name('area_variations.markPrinted');
    // Phase 1F (F5A): HTTP area-variation import restricted to super-admin.
    Route::post('/area-variations/import', [AreaVariationController::class, 'import'])->middleware('role:super-admin')->name('area-variations.import');
    Route::get('/area-variations/export-all', [AreaVariationController::class, 'exportAll'])->middleware('permission:areavariation.view')->name('area-variations.export-all');

    // Phase 1F: plot filter requires plot.view. Dropdown helpers stay auth-only.
    Route::get('/plots/filter', [PlotController::class, 'filter'])->middleware('permission:plot.view')->name('plots.filter');
    // Fetch Blocks by Project
    Route::get('/blocks/by-project/{project_id}', [BlockController::class, 'getBlocksByProject'])->name('blocks.byProject');
    // Fetch Streets by Block
    Route::get('/streets/by-block/{block_id}', [StreetController::class, 'getStreetsByBlock'])->name('streets.byBlock');
        // Phase 1F (F5A): unused GET importer also super-admin only.
    // Phase 1H: unique name for the existing GET importer (does not replace POST area-variations.import).
    Route::get('/import-area-variations', [AreaVariationController::class, 'importAreaVariations'])
        ->middleware('role:super-admin')
        ->name('area-variations.import-csv');
    // areavarition filter section depanded dropdown 
    Route::get('/ajax/blocks-by-project/{project}', function ($projectId) {
        return \App\Models\Block::where('project_id', $projectId)->orderBy('block_name')->get(['id', 'block_name']);
    })->name('ajax.blocks.by.project');
    // route for excel exports
    Route::get('/projects/{project}/blocks/excel', [BlockController::class, 'exportProjectBlocksExcel'])->middleware('permission:block.excel')->name('projects.blocks.excel');

});

Route::middleware(['auth','permission:user.view'])->prefix('admin')->name('admin.')->group(function () {
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('permission:user.delete')->name('users.destroy');
    
});

// Route::middleware(['auth','role:admin|super-admin'])->prefix('admin')->name('admin.')->group(function () {
Route::middleware(['auth','permission:role.view'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->middleware('permission:role.create')->name('roles.create');   
    Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:role.create')->name('roles.store');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:role.edit')->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('permission:role.edit')->name('roles.update');
    // Route::delete('/roles',[RoleController::class, 'destroy'])->middleware('permission:role.destroy')->name('roles.destroy');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:role.delete')->name('roles.destroy');

});

// Phase 1B/1D: permissions — view by permission; create/delete super-admin only; names immutable.
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/permissions', [PermissionController::class, 'index'])->middleware('permission:permission.view')->name('permissions.index');
    Route::get('/permissions/create', [PermissionController::class, 'create'])
        ->middleware(['role:super-admin', 'permission:permission.create'])
        ->name('permissions.create');
    Route::post('/permissions', [PermissionController::class, 'store'])
        ->middleware(['role:super-admin', 'permission:permission.create'])
        ->name('permissions.store');
    // Read-only details (permission names are immutable — update always 403).
    Route::get('/permissions/{permission}/edit', [PermissionController::class, 'edit'])
        ->middleware('permission:permission.view')
        ->name('permissions.edit');
    // Names are immutable — endpoint retained for compatibility but always 403 in controller.
    Route::put('/permissions/{permission}', [PermissionController::class, 'update'])
        ->name('permissions.update');
    Route::patch('/permissions/{permission}', [PermissionController::class, 'update']);
    Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])
        ->middleware(['role:super-admin', 'permission:permission.delete'])
        ->name('permissions.destroy');
});

// AJAX routes of possession-case
// Phase 1A: require authentication for previously public sensitive modules.
// Phase 1B: mutating deferred-module routes temporarily limited to admin|super-admin.
Route::middleware('auth')->group(function () {
    Route::get('possession-cases/ajax/blocks/{projectId}', [PossessionCaseController::class, 'getBlocks'])->name('possession-cases.ajax.blocks');
    Route::get('possession-cases/ajax/streets/{blockId}', [PossessionCaseController::class, 'getStreets'])->name('possession-cases.ajax.streets');
    Route::get('possession-cases/ajax/search-plots', [PossessionCaseController::class, 'searchPlots'])->name('possession-cases.ajax.search-plots');
    Route::get('possession-cases/ajax/property-types/{projectId}', [PossessionCaseController::class, 'getPropertyTypes'])->name('possession-cases.ajax.property-types');
    Route::get('possession-cases/report', [PossessionCaseController::class, 'report'])->name('possession-cases.report');
    Route::get('possession-cases', [PossessionCaseController::class, 'index'])->name('possession-cases.index');

    Route::middleware('role:admin|super-admin')->group(function () {
        // Static paths before {possession_case} binding.
        Route::get('possession-cases/create', [PossessionCaseController::class, 'create'])->name('possession-cases.create');
        Route::post('possession-cases', [PossessionCaseController::class, 'store'])->name('possession-cases.store');
        Route::post('/possession-cases/import/validate', [PossessionCaseController::class, 'validateImport'])->name('possession-cases.import.validate');
        Route::post('/possession-cases/import', [PossessionCaseController::class, 'import'])->name('possession-cases.import');
        Route::get('/possession-cases/import/preview', [PossessionCaseController::class, 'importPreview'])->name('possession-cases.import.preview');
        Route::get('/possession-cases/import/validation-result', [PossessionCaseController::class, 'importValidationResult'])->name('possession-cases.import.validation-result');
        Route::post('/possession-cases/import/execute', [PossessionCaseController::class, 'executeImport'])->name('possession-cases.import.execute');
        Route::get('possession-cases/{possession_case}/edit', [PossessionCaseController::class, 'edit'])->name('possession-cases.edit');
        Route::put('possession-cases/{possession_case}', [PossessionCaseController::class, 'update'])->name('possession-cases.update');
        Route::patch('possession-cases/{possession_case}', [PossessionCaseController::class, 'update']);
        Route::delete('possession-cases/{possession_case}', [PossessionCaseController::class, 'destroy'])->name('possession-cases.destroy');
    });

    Route::get('possession-cases/{possession_case}', [PossessionCaseController::class, 'show'])->name('possession-cases.show');

    // property type / assignment / plot-size assignment routes
    Route::get('property-types', [PropertyTypeController::class, 'index'])->name('property-types.index');
    Route::get('/property-type-assignments/blocks/{project_id}',[PropertyTypeAssignmentController::class, 'getBlocks'])->name('property-type-assignments.blocks');
    Route::get('property-type-assignments', [PropertyTypeAssignmentController::class, 'index'])->name('property-type-assignments.index');
    Route::get('/plot-size-assignments/blocks/{project_id}', [PlotSizeAssignmentController::class, 'getBlocks'])->name('plot-size-assignments.blocks');
    Route::get('/plot-size-assignments/sizes/{project_id}', [PlotSizeAssignmentController::class, 'getSizes'])->name('plot-size-assignments.sizes');
    Route::get('plot-size-assignments', [PlotSizeAssignmentController::class, 'index'])->name('plot-size-assignments.index');

    Route::middleware('role:admin|super-admin')->group(function () {
        Route::get('property-types/create', [PropertyTypeController::class, 'create'])->name('property-types.create');
        Route::post('property-types', [PropertyTypeController::class, 'store'])->name('property-types.store');
        Route::get('property-types/{property_type}/edit', [PropertyTypeController::class, 'edit'])->name('property-types.edit');
        Route::put('property-types/{property_type}', [PropertyTypeController::class, 'update'])->name('property-types.update');
        Route::patch('property-types/{property_type}', [PropertyTypeController::class, 'update']);
        Route::delete('property-types/{property_type}', [PropertyTypeController::class, 'destroy'])->name('property-types.destroy');

        Route::get('property-type-assignments/create', [PropertyTypeAssignmentController::class, 'create'])->name('property-type-assignments.create');
        Route::post('property-type-assignments', [PropertyTypeAssignmentController::class, 'store'])->name('property-type-assignments.store');
        Route::get('property-type-assignments/{property_type_assignment}/edit', [PropertyTypeAssignmentController::class, 'edit'])->name('property-type-assignments.edit');
        Route::put('property-type-assignments/{property_type_assignment}', [PropertyTypeAssignmentController::class, 'update'])->name('property-type-assignments.update');
        Route::patch('property-type-assignments/{property_type_assignment}', [PropertyTypeAssignmentController::class, 'update']);
        Route::delete('property-type-assignments/{property_type_assignment}', [PropertyTypeAssignmentController::class, 'destroy'])->name('property-type-assignments.destroy');

        Route::get('plot-size-assignments/create', [PlotSizeAssignmentController::class, 'create'])->name('plot-size-assignments.create');
        Route::post('plot-size-assignments', [PlotSizeAssignmentController::class, 'store'])->name('plot-size-assignments.store');
        Route::get('plot-size-assignments/{plot_size_assignment}/edit', [PlotSizeAssignmentController::class, 'edit'])->name('plot-size-assignments.edit');
        Route::put('plot-size-assignments/{plot_size_assignment}', [PlotSizeAssignmentController::class, 'update'])->name('plot-size-assignments.update');
        Route::patch('plot-size-assignments/{plot_size_assignment}', [PlotSizeAssignmentController::class, 'update']);
        Route::delete('plot-size-assignments/{plot_size_assignment}', [PlotSizeAssignmentController::class, 'destroy'])->name('plot-size-assignments.destroy');
    });
});
// test 2 end

// end property type assignment routes

