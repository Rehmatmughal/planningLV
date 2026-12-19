# Update commands inventory

Phase 1 and Phase 1B text was not present in this workspace when Phase 1C was written (`docs/` did not exist). This file records the Phase 1C audit only. Earlier phase notes were not reconstructed.

## Phase 1C — Operational Safety & Runtime Verification

### 1. Audit date and scope

- Date: 15 Dec 2026.
- Scope: static inspection of command classes, Composer autoload, Laravel 12 command discovery, the Area Variation GET importer, legacy plot import commands, and the database backup schedule plus the local Windows Task Scheduler entry.
- No PHP, routes, config, or database files were changed. No import, update, backup, restore, migration, seeder, or `schedule:run` was executed. The GET importer was not requested over HTTP.

### 2. Duplicate command classes

Files named in the prior finding:

| Path | On disk this audit |
|---|---|
| `app/Console/Commands/PreviewAndUpdatePlotsFromCsv.php` | Present. `namespace App\Console\Commands; class PreviewAndUpdatePlotsFromCsv`. |
| `app/Console/Commands/PreviewAndUpdatePlotsFromCsv - BackupOnly.php` | Not in the working tree. `git status` shows an unstaged deletion against HEAD. This audit did not delete, restore, or stage it. |
| `app/Console/Commands/PreviewAndUpdatePlotsFromCsv - 2nd time size and development working.php` | Same: unstaged deletion against HEAD. Not opened or restored here. |

`app/Console/Commands` currently contains only:

- `CreateDatabaseBackup.php`
- `ImportAreaVariations.php`
- `ImportPlotsFromCsv.php`
- `ImportPlotsNew.php`
- `PreviewAndUpdatePlotsFromCsv.php`

Composer (`composer.json`) PSR-4 maps `App\` to `app/`. `vendor/composer/autoload_real.php` does not call `setClassMapAuthoritative`, so a class missing from the classmap still loads by PSR-4. The generated classmap lists `ImportPlotsFromCsv` and `ImportPlotsNew`. It does not list `PreviewAndUpdatePlotsFromCsv` or `CreateDatabaseBackup`. Those two still resolve through PSR-4 to their canonical filenames.

Laravel command discovery (`Application::configure()` calls `withCommands()` with no arguments, which registers `app/Console/Commands`). `Illuminate\Foundation\Console\Kernel::findCommands()` loads every `*.php` file in that directory. The class name is derived from the filename (`commandClassFromFile`), then reflected. A file whose name is not the class name does not get `require`d, because reflection of the filename-derived class fails and the file is skipped.

Static conclusion:

- There is no current class-redeclaration conflict in the working tree. Both archive files are unstaged deletions versus HEAD, so a checkout of HEAD would bring the duplicate class declarations back.
- If those archives are put back into `app/Console/Commands`, Laravel discovery is unlikely to register them, because the filename would not match `PreviewAndUpdatePlotsFromCsv`.
- `composer dump-autoload` that classmaps every PHP file could still see two files declaring the same class. That risk is latent, not current.
- Runtime Artisan boot was not run, so registration was not confirmed by `artisan list`.

Safest resolution, not applied: keep archives outside `app/` (or outside the project). Do not rename or delete anything until a separate approval. Do not generate an optimized classmap while duplicate class declarations exist.

### 3. `plots:update-from-csv` registration

Canonical class: `App\Console\Commands\PreviewAndUpdatePlotsFromCsv`.

Signature:

```text
plots:update-from-csv
  {--type= : size, development, lop, mortgage, or coordinates}
  {--mode=preview : preview or apply}
  {--file= : CSV file path}
  {--preview= : Preview report path for apply mode}
```

Description: `Safely preview and apply approved plot updates from CSV`.

Discovery path (static):

1. `Application::configure()` calls `withCommands()`, which adds `app/Console/Commands`.
2. `bootstrap/app.php` `withRouting(commands: routes/console.php)` adds only that file as a command route. It does not replace the Commands directory.
3. `routes/console.php` closes over `inspire` and `Schedule::command('database:backup')`. It does not register `plots:update-from-csv`.
4. No other explicit registration of this command was found.
5. The canonical file's `$signature` is the command name.

Supported types in `requiredColumnsForType()` and `handle()` match the documented set: `size`, `development`, `lop`, `mortgage`, `coordinates`.

Conclusion: **Registration likely but not runtime-confirmed.** No current discovery conflict. Artisan was not booted, so the loaded command list was not printed.

### 4. Area Variation mutating GET route

| Check | Result |
|---|---|
| URI / method | `GET /import-area-variations` |
| Route name | `area-variations.import-csv` |
| Group | `routes/web.php` `Route::middleware(['auth'])->group` (no `/admin` prefix) |
| Extra middleware | `role:super-admin` |
| Controller | `AreaVariationController::importAreaVariations()` |
| CSV | Fixed path `storage/app/Area-variations.csv` |
| Writes | `AreaVariation::create()` inside the row loop |
| Transaction | None around the loop |
| Partial completion | Yes. Each row has its own try/catch; failures are logged and the loop continues. Successful rows stay written. |
| Repeat calls | Yes. There is no existing-row guard before `create()`, so another GET inserts again. |
| CSRF | Not applied to GET. |
| UI / script references | None in Blade or JS. Feature tests in `Phase1FSecurityTest` and `Phase1HSecurityTest` call the route name. |

A separate POST route, `area-variations.import`, also exists and is `role:super-admin`. This audit does not treat that POST route as the GET importer.

Remediation plan (not implemented):

- Stop mutating on GET. Keep super-admin authorization.
- Use a POST form with Laravel CSRF, or the existing POST import path, after an explicit preview.
- Validate the uploaded file and headers before any write.
- Wrap the write in a transaction. On failure, roll back and return a row-level error report.
- Reject or skip rows that already exist, and return created/skipped/failed counts.
- Leave current GET behavior unchanged until that replacement is approved. Do not remove the route in the same change as the POST workflow without a test that guests and non-super-admins still cannot reach it.

### 5. Legacy plot import safety

Neither command was executed.

#### `import:plots` (`ImportPlotsFromCsv`)

1. CSV: `storage/app/V-2_List_of_plots-temp.csv` (hard-coded).
2. Connection: default Laravel connection. No database-name allowlist.
3. Tables via models: projects, blocks, streets, plotsizes, plot category types, plots, lop statuses, mortgage statuses, plot coordinates, development statuses.
4. Insert: `firstOrCreate` for project, block, street, size, category, plot, and development.
5. Existing plot core fields (`size_id`, `category_id`, `numbering_type`) are not refreshed when the plot already exists. `LopStatus`, `MortgageStatus`, and `PlotCoordinate` use `updateOrCreate`, so existing rows are overwritten. Existing development rows are left as-is (`firstOrCreate`).
6. One `DB::beginTransaction()` around the whole file. `commit` after the loop.
7. Any exception rolls back the whole import and prints the message. A missing file returns before the transaction. No row counts.
8. Activity logging is left at the application default (not disabled here).
9. No header allow-list. `array_combine` assumes the header matches every row. No preview or approval flag.
10. `use App\Models\PlotSize` while the class is `App\Models\Plotsize` in `app/Models/Plotsize.php`. Windows PHP resolves this. Linux PSR-4 expects `PlotSize.php` and can fail to autoload.

#### `import:plots-new` (`ImportPlotsNew`)

1. CSV: `storage/app/03a_GGGR-_List_of_commercial_plots-all-incPropertytype.csv` (hard-coded). Other paths are comments.
2. Default connection. No database allowlist. (`plots:update-from-csv` does have an allowlist; these imports do not.)
3. Same core tables as above, plus property types, property type assignments, and plot size assignments. Development is included.
4. `firstOrCreate` for project, block, street, property type, assignments, size, category, and plot.
5. Plot core fields are not updated when the lookup keys already match. `LopStatus`, `MortgageStatus`, `PlotCoordinate`, and `DevelopmentStatus` use `updateOrCreate`, so those existing rows are overwritten.
6. One transaction around the loop.
7. Throwable rolls back and returns failure. Missing file or missing required column returns failure before writes. No insert/update/skip counts.
8. `activity()->disableLogging()` for the loop, re-enabled in `finally`.
9. Required-column check only. No per-field validation, no preview, no approval switch.
10. This command imports `App\Models\Plotsize`, which matches the file and class. The Linux `PlotSize` mismatch is specific to `import:plots`.

Safe future plan (not implemented):

- Default both commands to preview. Apply only with an explicit flag after a written preview.
- Allowlist database names the same way `plots:update-from-csv` already does.
- Validate headers and each record before writes. Report insert, update, and skip counts.
- Keep a single transaction. Re-enable activity logging for apply mode.
- Fix the `PlotSize` import to `Plotsize` before any Linux run.
- After the preview workflow is in use, deprecate `import:plots` and `import:plots-new` so operators use `plots:update-from-csv` or a reviewed web preview. Do not delete the commands in the deprecation change.

### 6. Scheduled database backup

Laravel definition in `routes/console.php`:

```php
Schedule::command('database:backup')
    ->weeklyOn(1, '12:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/database-backup-scheduler.log'));
```

That is Monday at 12:00. The schedule existing in source is not the same as the scheduler process running.

`database:backup` is `CreateDatabaseBackup`, which calls `DatabaseBackupService::create()`:

- Destination directory: `D:\DatabaseBackups`.
- Tool: `D:\xampp\mysql\bin\mysqldump.exe` (file is present).
- Database: `config('database.default')` and that connection's database name. No allowlist in the backup service.
- Filename: `database-backup-Ymd_His-<8 random chars>.sql`, opened with `fopen(..., 'x')`, so a name collision does not overwrite.
- Failure: non-zero mysqldump exit, missing file, or zero-byte file throws. The incomplete file is unlinked when it is a normal file. The error is written to the Laravel log. The command prints a short failure line.
- Retention: none. Nothing in the service deletes old backups.
- Output check: exit code, file exists, size > 0. No SQL content checksum.
- Web UI: `admin/database-backups` index, POST create, and download. No restore action in the controller or service.
- Restore procedure: not found in application code. Not verified as an external document, because `docs/` did not exist before this audit.

Windows Task Scheduler (read-only query of `\Planning LV - Weekly Database Backup`):

| Field | Value |
|---|---|
| Status | Disabled |
| Task to run | `D:\php83\php.exe artisan schedule:run --verbose` |
| Start in | `D:\xampp\htdocs\planningLV working` |
| Schedule shown | Daily, start 12:42:12 AM, repeat every 5 minutes |
| Last run | 29 Oct 2026, 1:02:48 PM, last result 0 |
| Next run | N/A while disabled |

`D:\php83\php.exe` exists. It is not the XAMPP PHP binary. This audit did not execute it.

`storage/logs/database-backup-scheduler.log` does not exist, so there is no scheduler log showing that `database:backup` ran.

`D:\DatabaseBackups` exists and contains two `.sql` files, dated 21 Oct 2026 and 24 Oct 2026. One name matches the service pattern. Their presence shows that a backup file was written at those times. It does not show that the Monday 12:00 schedule produced them. The task is disabled now.

Conclusion:

- Laravel schedule: defined.
- Scheduler infrastructure: a task exists, points at this project, and is **disabled**.
- Successful scheduled backup: **not verified**.

### 7. Risk register

| ID | Issue | Severity | Evidence | Operational impact | Recommended action |
|---|---|---|---|---|---|
| R1 | Duplicate command classes | Low (current) / Medium if archives return | Archive files are absent. Discovery skips filename-mismatched classes. Composer classmap could still collide. | No current redeclaration. A restored archive plus classmap dump could make autoload ambiguous. | Keep archives out of `app/Console/Commands`. |
| R2 | `plots:update-from-csv` registration not runtime-confirmed | Low | Signature and `withCommands()` discovery match. Artisan was not booted. | Command should register. Not proven by `artisan list`. | Read-only `artisan list` in a later approved check. Do not run the command. |
| R3 | Area Variation import on GET | High | `GET /import-area-variations`, `AreaVariation::create()`, no transaction, per-row catch, no duplicate guard. Super-admin only. | A super-admin request, including a repeated or prefetched GET, inserts rows and can leave a partial import. | Replace with POST, CSRF, preview, and a transaction. |
| R4 | Legacy imports have no preview or approval | High | `import:plots` and `import:plots-new` write immediately. | Running either command changes live data with no dry run. | Preview-by-default and an explicit apply flag. |
| R5 | Hard-coded CSV paths | Medium | Both imports and the GET importer use fixed `storage/app` paths. | The wrong file at that path is what gets imported. | Require `--file` or an upload. Remove the fixed default before apply. |
| R6 | Legacy imports have no database allowlist | High | Neither import checks `DB::connection()->getDatabaseName()`. The CSV update command does. | An import against the wrong `.env` database still runs. | Same allowlist as `plots:update-from-csv`. |
| R7 | `PlotSize` vs `Plotsize` | Medium on Linux, Low on this Windows host | `import:plots` imports `App\Models\PlotSize`. Class file is `Plotsize.php`. | Linux autoload can fail the import. Windows hides it. | Change the import to `Plotsize` when edits are approved. |
| R8 | Backup scheduler not active | Medium | Laravel Monday 12:00 schedule exists. Windows task is Disabled. Scheduler log file is absent. | Weekly backup will not run until the task is enabled and `schedule:run` actually fires the command. | Confirm PHP extensions on `D:\php83\php.exe`, then enable the task only after a planned check. Do not enable it in this audit. |
| R9 | No restore procedure | Medium | No restore method in `DatabaseBackupService` or `DatabaseBackupController`. | A backup file cannot be applied from the application. Recovery steps are undocumented here. | Write a restore runbook. Do not test restore in production. |
| R10 | No backup retention | Low | `create()` never deletes older files. | The backup disk grows. It does not by itself corrupt data. | Add a reviewed retention policy later. |

### 8. Recommended remediation sequence

1. Resolve duplicate command-class risk. Archives are already absent. Make that the rule before any classmap rebuild, so later command work is unambiguous.
2. Resolve the Area Variation GET importer. It is an authorized but CSRF-free write and can duplicate rows. This does not depend on the command archives.
3. Put a preview, approval, and database allowlist policy on `import:plots` and `import:plots-new` before anyone runs them again. The safer `plots:update-from-csv` path already has preview/apply and an allowlist; do not bypass it.
4. Verify the backup task and write the restore steps. The task is disabled, so this is recovery readiness, not an active outage fix. Do this before relying on the Monday schedule.
5. Plan a Plot Bulk Update web screen on top of the existing CSV preview/apply command. Depends on items 1 and 3 so the UI does not call an unsafe importer.
6. Plan a dedicated Coordinate Management UI (project, property type, block, street, size, and a filter for plots with no coordinates). Depends on item 5 only for shared plot filters; it can be specified in parallel, but it should not be built in the same change as the GET-import removal.

### 9. Runtime checks not performed

| Check | Why skipped |
|---|---|
| `php artisan list` / booting Artisan | Boot can write caches and open the configured database. Not required to see the static registration path. |
| `plots:update-from-csv` with any arguments | Forbidden. It can preview or apply CSV writes. |
| `import:plots`, `import:plots-new`, `import:area-variations` | Forbidden writes. |
| HTTP call to `/import-area-variations` | Forbidden. The method inserts rows. |
| `schedule:run`, `schedule:work`, mysqldump, restore | Forbidden. Would create or apply a backup. |
| Executing `D:\php83\php.exe` | Could bootstrap the app. Presence of the file was checked only. |
| Reading `.env` or backup SQL contents | Avoid secrets and production data. |

### 10. Remaining unknowns

- Whether a booted Artisan process lists `plots:update-from-csv` exactly once.
- Whether `D:\php83\php.exe` has the PDO MySQL extension the dump command's Laravel boot needs.
- Who created the two October backup files (web button vs a manual dump). The scheduler log that would show `database:backup` is missing.
- Where the earlier Phase 1 / Phase 1B inventory text went. It was not in this workspace.
- Whether the archive command files exist on another machine or branch. They are not in this working tree.
