<?php

namespace App\Services;

use App\Models\Accident;
use App\Models\Apprehension;
use App\Models\CctvRequest;
use App\Models\ElectricalIncident;
use App\Models\Violation;
use App\Models\WasteDisposal;

class ReportService
{
    /**
     * Module definitions: key => [model class, date column].
     *
     * @var array<string, array{0: class-string<\Illuminate\Database\Eloquent\Model>, 1: string}>
     */
    private const MODULES = [
        'cctvRequests' => [CctvRequest::class, 'request_date'],
        'violations' => [Violation::class, 'violation_date'],
        'apprehensions' => [Apprehension::class, 'apprehension_date'],
        'accidents' => [Accident::class, 'accident_date'],
        'wasteDisposals' => [WasteDisposal::class, 'incident_date'],
        'electricalIncidents' => [ElectricalIncident::class, 'incident_date'],
    ];

    /**
     * Human-readable module labels.
     *
     * @var array<string, string>
     */
    private const MODULE_LABELS = [
        'cctvRequests' => 'CCTV Requests',
        'violations' => 'Traffic Violations',
        'apprehensions' => 'Apprehensions',
        'accidents' => 'Accidents',
        'wasteDisposals' => 'Waste Disposal',
        'electricalIncidents' => 'Electrical Incidents',
    ];

    /**
     * Get module record counts for a specific month/year.
     *
     * @return array<string, int>
     */
    public function getMonthlyModuleCounts(int $year, int $month): array
    {
        $result = [];
        $total = 0;

        foreach (self::MODULES as $key => [$modelClass, $dateColumn]) {
            $count = $modelClass::query()
                ->whereYear($dateColumn, $year)
                ->whereMonth($dateColumn, $month)
                ->count();

            $result[$key] = $count;
            $total += $count;
        }

        $result['total'] = $total;

        return $result;
    }

    /**
     * Get annual module counts broken down by month.
     *
     * Returns array of 12 monthly rows, each with per-module counts plus totals.
     *
     * @return list<array<string, string|int>>
     */
    public function getAnnualModuleCounts(int $year): array
    {
        $monthNames = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        $rows = [];

        foreach (range(1, 12) as $month) {
            $row = ['month' => $monthNames[$month]];
            $monthTotal = 0;

            foreach (self::MODULES as $key => [$modelClass, $dateColumn]) {
                $count = $modelClass::query()
                    ->whereYear($dateColumn, $year)
                    ->whereMonth($dateColumn, $month)
                    ->count();

                $row[$key] = $count;
                $monthTotal += $count;
            }

            $row['total'] = $monthTotal;
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Get year totals per module plus grand total.
     *
     * @return array<string, int>
     */
    public function getAnnualTotals(int $year): array
    {
        $result = [];
        $grandTotal = 0;

        foreach (self::MODULES as $key => [$modelClass, $dateColumn]) {
            $count = $modelClass::query()
                ->whereYear($dateColumn, $year)
                ->count();

            $result[$key] = $count;
            $grandTotal += $count;
        }

        $result['total'] = $grandTotal;

        return $result;
    }

    /**
     * Get human-readable label for a module key.
     */
    public function getModuleLabel(string $key): string
    {
        return self::MODULE_LABELS[$key] ?? $key;
    }

    /**
     * Get all module labels.
     *
     * @return array<string, string>
     */
    public function getModuleLabels(): array
    {
        return self::MODULE_LABELS;
    }
}
