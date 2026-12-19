<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlotDataUpdateController extends Controller
{
    private const SESSION_KEY = 'plot_data_update';

    private const RETENTION_HOURS = 24;

    private const PAGE_SIZE = 50;

    public const CATEGORIES = [
        'size' => [
            'label' => 'Plot Size',
            'permissions' => ['plot.edit', 'plot.update'],
            'headers' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'Size'],
        ],
        'development' => [
            'label' => 'Development',
            'permissions' => ['development.edit'],
            'headers' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'sewer_manholes', 'asphalt_tst', 'overall_status'],
        ],
        'lop' => [
            'label' => 'LOP Status',
            'permissions' => ['lop.edit'],
            'headers' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'LOP-Status'],
        ],
        'mortgage' => [
            'label' => 'Mortgage Status',
            'permissions' => ['lop.edit'],
            'headers' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'is_Mortgage'],
        ],
        'coordinates' => [
            'label' => 'Plot Coordinates',
            'permissions' => ['plot.edit', 'plot.update'],
            'headers' => ['Project', 'Block', 'Street', 'Plot No', 'Property Type', 'numbering_type', 'Easting', 'Northing', 'Rotation', 'UTM_E', 'UTM_N', 'Latitude', 'Longitude'],
        ],
    ];

    public function index(Request $request): View
    {
        $this->purgeExpiredBatches();

        return view('plot-data-updates.index', [
            'categories' => $this->allowedCategories(),
            'batch' => $this->presentBatch(session(self::SESSION_KEY), (int) $request->query('page', 1)),
        ]);
    }

    public function template(string $type): StreamedResponse
    {
        $category = $this->authorizedCategory($type);

        return response()->streamDownload(function () use ($category) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $category['headers']);
            fclose($handle);
        }, $type.'-template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $this->purgeExpiredBatches();

        $type = (string) $request->input('type');
        $category = $this->authorizedCategory($type);

        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $upload = $request->file('file');
        $extension = strtolower((string) $upload->getClientOriginalExtension());
        if ($extension !== 'csv' || str_contains((string) $upload->getClientOriginalName(), '..')) {
            return back()->withErrors([
                'file' => 'Upload a CSV file. The server does not accept a filesystem path.',
            ])->withInput();
        }

        $previous = session(self::SESSION_KEY);
        if (is_array($previous) && isset($previous['directory'])) {
            $this->deleteBatchDirectory((string) $previous['directory']);
        }

        $token = (string) Str::uuid();
        $relative = 'plot-data-updates/'.auth()->id().'/'.$token;
        $upload->storeAs($relative, 'source.csv', 'local');

        $source = $this->absoluteBatchFile($relative, 'source.csv');
        $preview = $this->absoluteBatchFile($relative, 'preview.csv');
        $hash = hash_file('sha256', $source);

        $exit = Artisan::call('plots:update-from-csv', [
            '--type' => $category['command'],
            '--mode' => 'preview',
            '--file' => $source,
            '--report' => $preview,
        ]);

        if ($exit !== 0 || ! is_file($preview) || ! is_file($preview.'.meta.json')) {
            $message = $this->publicCommandError(Artisan::output());
            $this->deleteBatchDirectory($relative);

            return back()->with('plot_update_error', $message)->withInput();
        }

        $meta = json_decode((string) File::get($preview.'.meta.json'), true);
        if (
            ! is_array($meta)
            || ($meta['type'] ?? '') !== $category['command']
            || ($meta['source_sha256'] ?? '') !== $hash
        ) {
            $this->deleteBatchDirectory($relative);

            return back()->with('plot_update_error', 'Preview metadata could not be verified. Generate a new preview.');
        }

        session([self::SESSION_KEY => [
            'token' => $token,
            'user_id' => auth()->id(),
            'type' => $category['command'],
            'directory' => $relative,
            'source_sha256' => $hash,
            'approved_rows' => [],
            'approved' => false,
            'result' => null,
        ]]);

        return redirect()
            ->route('plot-data-updates.index')
            ->with('plot_update_success', 'Preview created. No database records were updated.');
    }

    public function approve(Request $request): RedirectResponse
    {
        $batch = $this->verifiedBatch();
        $report = $this->inspectReport($batch, (int) $request->input('page', 1));
        $ready = $report['ready'];
        $requested = array_map('strval', (array) $request->input('rows', []));

        if ($request->boolean('approve_all')) {
            $selected = array_keys($ready);
        } else {
            $selected = [];
            foreach ($batch['approved_rows'] ?? [] as $sourceRow) {
                $sourceRow = (string) $sourceRow;
                if (! isset($report['page_rows'][$sourceRow]) && isset($ready[$sourceRow])) {
                    $selected[] = $sourceRow;
                }
            }
            foreach ($requested as $sourceRow) {
                if (! isset($ready[$sourceRow]) || ! isset($report['page_rows'][$sourceRow])) {
                    return back()->with('plot_update_error', 'Only READY rows can be approved. Nothing was applied.');
                }
                $selected[] = $sourceRow;
            }
        }

        $selected = array_values(array_unique($selected));
        if ($selected === []) {
            return back()->with('plot_update_error', 'Select at least one READY row. Nothing was applied.');
        }

        $batch['approved_rows'] = $selected;
        $batch['approved'] = true;
        $batch['result'] = null;
        session([self::SESSION_KEY => $batch]);

        return redirect()
            ->route('plot-data-updates.index', ['page' => $report['page']])
            ->with('plot_update_success', count($selected).' READY row(s) marked for approval. Review the confirmation before applying.');
    }

    public function download(): StreamedResponse
    {
        $batch = $this->verifiedBatch();
        $paths = $this->batchPaths($batch);
        $this->assertMetadata($batch, $paths['source'], $paths['preview']);

        $filename = $batch['type'].'-preview-'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($paths) {
            $input = fopen($paths['preview'], 'rb');
            if ($input === false) {
                return;
            }
            fpassthru($input);
            fclose($input);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function apply(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm' => ['accepted'],
        ]);

        $batch = $this->verifiedBatch();
        $paths = $this->batchPaths($batch);
        $this->assertMetadata($batch, $paths['source'], $paths['preview']);

        if (! ($batch['approved'] ?? false) || ($batch['approved_rows'] ?? []) === []) {
            return back()->with('plot_update_error', 'Approve at least one READY row before applying.');
        }

        try {
            $this->writeApprovals($paths['preview'], $batch['approved_rows']);
        } catch (RuntimeException $e) {
            return back()->with('plot_update_error', $e->getMessage());
        }

        $exit = Artisan::call('plots:update-from-csv', [
            '--type' => $batch['type'],
            '--mode' => 'apply',
            '--file' => $paths['source'],
            '--preview' => $paths['preview'],
        ]);
        $output = Artisan::output();

        if ($exit !== 0) {
            $this->writeApprovals($paths['preview'], []);

            return back()->with('plot_update_error', $this->publicCommandError($output));
        }

        $applied = 0;
        if (preg_match('/Approved records updated successfully:\s*(\d+)/', $output, $matches)) {
            $applied = (int) $matches[1];
        }

        $type = $batch['type'];
        $this->deleteBatchDirectory($batch['directory']);
        session([self::SESSION_KEY => [
            'token' => null,
            'user_id' => auth()->id(),
            'type' => $type,
            'directory' => null,
            'source_sha256' => null,
            'approved_rows' => [],
            'approved' => false,
            'result' => [
                'applied' => $applied,
                'message' => 'Approved records updated successfully: '.$applied.'. Unapproved rows were skipped.',
            ],
        ]]);

        return redirect()
            ->route('plot-data-updates.index')
            ->with('plot_update_success', 'Approved records updated successfully: '.$applied.'.');
    }

    private function allowedCategories(): array
    {
        $allowed = [];
        foreach (self::CATEGORIES as $type => $category) {
            if ($this->userCanUpdate($category['permissions'])) {
                $allowed[$type] = $category + ['command' => $type];
            }
        }

        return $allowed;
    }

    private function authorizedCategory(string $type): array
    {
        $categories = $this->allowedCategories();
        abort_unless(isset($categories[$type]), 403);

        return $categories[$type];
    }

    private function userCanUpdate(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (auth()->user()->can($permission)) {
                return true;
            }
        }

        return false;
    }

    private function verifiedBatch(): array
    {
        $batch = session(self::SESSION_KEY);
        if (
            ! is_array($batch)
            || empty($batch['directory'])
            || (int) ($batch['user_id'] ?? 0) !== (int) auth()->id()
            || ! isset(self::CATEGORIES[$batch['type'] ?? ''])
        ) {
            abort(403, 'This preview is not available for the current user.');
        }

        $this->authorizedCategory((string) $batch['type']);
        $this->batchPaths($batch);

        return $batch;
    }

    private function batchPaths(array $batch): array
    {
        $relative = (string) ($batch['directory'] ?? '');
        $userId = (int) auth()->id();
        if (! preg_match('#^plot-data-updates/'.$userId.'/[0-9a-fA-F-]{36}$#', $relative)) {
            abort(403, 'This preview is not available for the current user.');
        }

        return [
            'source' => $this->absoluteBatchFile($relative, 'source.csv'),
            'preview' => $this->absoluteBatchFile($relative, 'preview.csv'),
        ];
    }

    private function absoluteBatchFile(string $relativeDirectory, string $name): string
    {
        if (! in_array($name, ['source.csv', 'preview.csv'], true)) {
            abort(403);
        }

        $root = realpath(storage_path('app/private/plot-data-updates'));
        $directory = realpath(storage_path('app/private/'.$relativeDirectory));
        if ($root === false || $directory === false) {
            abort(403, 'This preview is not available for the current user.');
        }

        $rootPrefix = rtrim(strtolower($root), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $directoryPrefix = rtrim(strtolower($directory), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if (! str_starts_with($directoryPrefix, $rootPrefix)) {
            abort(403, 'This preview is not available for the current user.');
        }

        return $directory.DIRECTORY_SEPARATOR.$name;
    }

    private function assertMetadata(array $batch, string $source, string $preview): void
    {
        $metaPath = $preview.'.meta.json';
        $meta = is_file($metaPath) ? json_decode((string) File::get($metaPath), true) : null;
        $hash = is_file($source) ? hash_file('sha256', $source) : '';
        $report = is_file($preview) ? realpath($preview) : false;
        $metaReport = is_array($meta) ? realpath((string) ($meta['report_file'] ?? '')) : false;

        if (
            ! is_array($meta)
            || ($meta['type'] ?? '') !== $batch['type']
            || ($meta['source_sha256'] ?? '') === ''
            || ($meta['source_sha256'] ?? '') !== $batch['source_sha256']
            || ($meta['source_sha256'] ?? '') !== $hash
            || $report === false
            || $metaReport === false
            || strtolower($report) !== strtolower($metaReport)
        ) {
            abort(403, 'Preview file, category, or hash could not be verified.');
        }
    }

    private function inspectReport(array $batch, int $page): array
    {
        $paths = $this->batchPaths($batch);
        $this->assertMetadata($batch, $paths['source'], $paths['preview']);

        $page = max(1, $page);
        $report = $this->readReportPage($paths['preview'], $page);
        $pages = max(1, (int) ceil($report['total'] / self::PAGE_SIZE));
        if ($report['total'] > 0 && $page > $pages) {
            $report = $this->readReportPage($paths['preview'], $pages);
        }
        $report['pages'] = $report['total'] > 0 ? $pages : 1;

        return $report;
    }

    private function readReportPage(string $preview, int $page): array
    {
        $handle = fopen($preview, 'r');
        if ($handle === false) {
            abort(403, 'Preview file, category, or hash could not be verified.');
        }

        $header = fgetcsv($handle);
        $rows = [];
        $counts = [];
        $ready = [];
        $pageRows = [];
        $total = 0;
        $offset = max(0, ($page - 1) * self::PAGE_SIZE);

        if (is_array($header)) {
            while (($values = fgetcsv($handle)) !== false) {
                if (count($values) !== count($header)) {
                    continue;
                }
                $record = array_combine($header, $values);
                $status = (string) ($record['Status'] ?? 'UNKNOWN');
                $counts[$status] = ($counts[$status] ?? 0) + 1;
                $sourceRow = (string) ($record['Source Row'] ?? '');
                if ($status === 'READY' && $sourceRow !== '') {
                    $ready[$sourceRow] = true;
                }
                if ($total >= $offset && count($rows) < self::PAGE_SIZE) {
                    $rows[] = $record;
                    $pageRows[$sourceRow] = $status;
                }
                $total++;
            }
        }
        fclose($handle);

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => $counts,
            'ready' => $ready,
            'page_rows' => $pageRows,
            'page' => $page,
        ];
    }

    private function writeApprovals(string $preview, array $approvedRows): void
    {
        $approved = [];
        foreach ($approvedRows as $row) {
            $approved[(string) $row] = true;
        }

        $handle = fopen($preview, 'r');
        if ($handle === false) {
            throw new RuntimeException('The preview report could not be read.');
        }

        $header = fgetcsv($handle);
        if (! is_array($header) || ! in_array('Approve', $header, true) || ! in_array('Status', $header, true)) {
            fclose($handle);
            throw new RuntimeException('The preview report could not be read.');
        }

        $records = [];
        while (($values = fgetcsv($handle)) !== false) {
            if (count($values) !== count($header)) {
                fclose($handle);
                throw new RuntimeException('The preview report has an invalid row.');
            }
            $record = array_combine($header, $values);
            $sourceRow = (string) ($record['Source Row'] ?? '');
            if (isset($approved[$sourceRow])) {
                if (($record['Status'] ?? '') !== 'READY') {
                    fclose($handle);
                    throw new RuntimeException('Only READY rows can be approved. Nothing was applied.');
                }
                $record['Approve'] = 'YES';
                unset($approved[$sourceRow]);
            } else {
                $record['Approve'] = 'NO';
            }
            $records[] = $record;
        }
        fclose($handle);

        if ($approved !== []) {
            throw new RuntimeException('An approved row was not found in this preview. Nothing was applied.');
        }

        $handle = fopen($preview, 'w');
        if ($handle === false) {
            throw new RuntimeException('The preview report could not be updated.');
        }
        fputcsv($handle, $header);
        foreach ($records as $record) {
            $line = [];
            foreach ($header as $column) {
                $line[] = $record[$column] ?? '';
            }
            fputcsv($handle, $line);
        }
        fclose($handle);
    }

    private function presentBatch(mixed $batch, int $page = 1): ?array
    {
        if (! is_array($batch)) {
            return null;
        }

        $presentation = [
            'type' => $batch['type'] ?? null,
            'label' => self::CATEGORIES[$batch['type'] ?? '']['label'] ?? null,
            'approved' => (bool) ($batch['approved'] ?? false),
            'approved_rows' => array_map('strval', $batch['approved_rows'] ?? []),
            'result' => $batch['result'] ?? null,
            'rows' => [],
            'total' => 0,
            'counts' => [],
            'page' => 1,
            'pages' => 1,
            'per_page' => self::PAGE_SIZE,
        ];

        if (empty($batch['directory'])) {
            return $presentation;
        }

        try {
            $report = $this->inspectReport($batch, $page);
        } catch (\Throwable) {
            return $presentation;
        }

        $presentation['rows'] = $report['rows'];
        $presentation['total'] = $report['total'];
        $presentation['counts'] = $report['counts'];
        $presentation['page'] = $report['page'];
        $presentation['pages'] = $report['pages'];

        return $presentation;
    }

    private function publicCommandError(string $output): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $output) ?: [];
        $safe = [];
        foreach ($lines as $line) {
            if (preg_match('/[A-Za-z]:\\\\|\/|\\\\|storage|plot-data-updates|\.meta\.json/i', $line)) {
                continue;
            }
            $line = trim($line);
            if ($line !== '') {
                $safe[] = $line;
            }
        }

        $message = implode(' ', array_slice($safe, 0, 3));

        return $message !== '' ? $message : 'The plot update could not be completed.';
    }

    private function purgeExpiredBatches(): void
    {
        $root = storage_path('app/private/plot-data-updates');
        if (! is_dir($root)) {
            return;
        }

        $cutoff = now()->subHours(self::RETENTION_HOURS)->getTimestamp();
        foreach (File::directories($root) as $userDirectory) {
            foreach (File::directories($userDirectory) as $batchDirectory) {
                if (filemtime($batchDirectory) !== false && filemtime($batchDirectory) < $cutoff) {
                    $relative = 'plot-data-updates/'.basename($userDirectory).'/'.basename($batchDirectory);
                    $this->deleteBatchDirectory($relative);
                }
            }
        }
    }

    private function deleteBatchDirectory(string $relative): void
    {
        if (! preg_match('#^plot-data-updates/\d+/[0-9a-fA-F-]{36}$#', $relative)) {
            return;
        }

        $directory = storage_path('app/private/'.$relative);
        $root = realpath(storage_path('app/private/plot-data-updates'));
        $real = realpath($directory);
        if ($root === false || $real === false || ! is_dir($real)) {
            return;
        }

        $rootPrefix = rtrim(strtolower($root), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if (! str_starts_with(strtolower($real).DIRECTORY_SEPARATOR, $rootPrefix)) {
            return;
        }

        File::deleteDirectory($real);
    }
}
