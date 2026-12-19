<?php

namespace App\Http\Controllers;

use App\Models\Plot;
use App\Models\PlotCoordinate;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlotCoordinateController extends Controller
{
    /**
     * Create or update the single coordinate row for this plot.
     * The plot comes from the route. A posted plot_id is ignored.
     */
    public function update(Request $request, Plot $plot)
    {
        $validated = $request->validate([
            'Easting' => ['required', 'numeric'],
            'Northing' => ['required', 'numeric'],
            'Rotation' => ['required', 'numeric'],
            'UTM_E' => ['required', 'numeric'],
            'UTM_N' => ['required', 'numeric'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $values = [
            'Easting' => $this->normalizeCoordinate($validated['Easting'], 'Easting', 99999999.99, 2),
            'Northing' => $this->normalizeCoordinate($validated['Northing'], 'Northing', 99999999.99, 2),
            'Rotation' => $this->normalizeCoordinate($validated['Rotation'], 'Rotation', 99999999.99, 2),
            'UTM_E' => $this->normalizeCoordinate($validated['UTM_E'], 'UTM_E', 99999999.99, 2),
            'UTM_N' => $this->normalizeCoordinate($validated['UTM_N'], 'UTM_N', 99999999.99, 2),
            'latitude' => $this->normalizeCoordinate($validated['latitude'], 'latitude', 90, 8),
            'longitude' => $this->normalizeCoordinate($validated['longitude'], 'longitude', 180, 8),
            'remarks' => filled($validated['remarks'] ?? null)
                ? trim((string) $validated['remarks'])
                : null,
        ];

        $existing = PlotCoordinate::query()
            ->where('plot_id', $plot->id)
            ->first();

        if ($existing && $existing->deleted_at !== null) {
            return back()
                ->withInput()
                ->with(
                    'coordinate_error',
                    'This coordinate record is soft-deleted and needs separate administrative review. It was not restored or changed.'
                );
        }

        try {
            DB::transaction(function () use ($plot, $values) {
                $row = PlotCoordinate::query()
                    ->where('plot_id', $plot->id)
                    ->lockForUpdate()
                    ->first();

                if ($row && $row->deleted_at !== null) {
                    throw ValidationException::withMessages([
                        'Easting' => 'This coordinate record is soft-deleted and needs separate administrative review.',
                    ]);
                }

                if ($row) {
                    $row->update($values);

                    return;
                }

                $plot->coordinates()->create($values);
            });
        } catch (QueryException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'coordinate_error',
                    'Coordinates could not be saved for this plot.'
                );
        }

        return redirect()
            ->route('plots.show', $plot->id)
            ->with(
                'coordinate_success',
                $existing
                    ? 'Plot coordinates updated.'
                    : 'Plot coordinates saved.'
            );
    }

    /**
     * Match plots:update-from-csv coordinate rounding and range checks.
     */
    private function normalizeCoordinate(mixed $raw, string $field, float $limit, int $scale): string
    {
        if (! is_numeric($raw)) {
            throw ValidationException::withMessages([
                $field => 'The '.$field.' must be a number.',
            ]);
        }

        $numeric = (float) $raw;

        if (! is_finite($numeric) || abs($numeric) > $limit) {
            throw ValidationException::withMessages([
                $field => 'The '.$field.' is outside the allowed range.',
            ]);
        }

        return number_format(round($numeric, $scale), $scale, '.', '');
    }
}
