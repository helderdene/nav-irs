<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentType;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Get module record counts for a specific month/year.
     *
     * @return array<string, int>
     */
    public function getMonthlyModuleCounts(int $year, int $month): array
    {
        $types = IncidentType::query()->active()->ordered()->get();

        $counts = Incident::query()
            ->selectRaw('incident_type_id, COUNT(*) as count')
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->groupBy('incident_type_id')
            ->pluck('count', 'incident_type_id');

        $result = [];
        $total = 0;

        foreach ($types as $type) {
            $count = (int) $counts->get($type->id, 0);
            $result[$type->slug] = $count;
            $total += $count;
        }

        $result['total'] = $total;

        return $result;
    }

    /**
     * Get annual module counts broken down by month.
     *
     * Returns array of 12 monthly rows, each with per-type counts plus totals.
     *
     * @return list<array<string, string|int>>
     */
    public function getAnnualModuleCounts(int $year): array
    {
        $types = IncidentType::query()->active()->ordered()->get();

        $counts = Incident::query()
            ->selectRaw($this->monthExpression('date').' as month, incident_type_id, COUNT(*) as count')
            ->whereYear('date', $year)
            ->groupBy('month', 'incident_type_id')
            ->get()
            ->groupBy('month');

        $monthNames = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        $rows = [];

        foreach (range(1, 12) as $m) {
            $row = ['month' => $monthNames[$m]];
            $monthData = $counts->get($m, collect());
            $monthTotal = 0;

            foreach ($types as $type) {
                $c = (int) ($monthData->firstWhere('incident_type_id', $type->id)?->count ?? 0);
                $row[$type->slug] = $c;
                $monthTotal += $c;
            }

            $row['total'] = $monthTotal;
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Get year totals per type plus grand total.
     *
     * @return array<string, int>
     */
    public function getAnnualTotals(int $year): array
    {
        $types = IncidentType::query()->active()->ordered()->get();

        $counts = Incident::query()
            ->selectRaw('incident_type_id, COUNT(*) as count')
            ->whereYear('date', $year)
            ->groupBy('incident_type_id')
            ->pluck('count', 'incident_type_id');

        $result = [];
        $grandTotal = 0;

        foreach ($types as $type) {
            $count = (int) $counts->get($type->id, 0);
            $result[$type->slug] = $count;
            $grandTotal += $count;
        }

        $result['total'] = $grandTotal;

        return $result;
    }

    /**
     * Get active type labels keyed by slug.
     *
     * @return array<string, string>
     */
    public function getActiveTypeLabels(): array
    {
        return IncidentType::query()->active()->ordered()
            ->pluck('name', 'slug')
            ->all();
    }

    /**
     * DB-agnostic month expression.
     */
    private function monthExpression(string $column): string
    {
        if (DB::getDriverName() === 'sqlite') {
            return "CAST(strftime('%m', {$column}) AS INTEGER)";
        }

        return "MONTH({$column})";
    }
}
