<?php

namespace App\Services;

use App\Models\IncidentType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Generate a unique document number in MMDDYY-####[-suffix] format.
     *
     * Uses DB-level locking (SELECT FOR UPDATE) to ensure atomic
     * counter increments within a transaction.
     */
    public function generate(string $module, Carbon $date, string $suffix = ''): string
    {
        $dateString = $date->format('Y-m-d');

        $nextNumber = DB::transaction(function () use ($module, $dateString) {
            $counter = DB::table('document_number_counters')
                ->where('module', $module)
                ->where('date', $dateString)
                ->lockForUpdate()
                ->first();

            if ($counter) {
                $nextNumber = $counter->last_number + 1;

                DB::table('document_number_counters')
                    ->where('id', $counter->id)
                    ->update([
                        'last_number' => $nextNumber,
                        'updated_at' => now(),
                    ]);
            } else {
                $nextNumber = 1;

                DB::table('document_number_counters')->insert([
                    'module' => $module,
                    'date' => $dateString,
                    'last_number' => $nextNumber,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $nextNumber;
        });

        $formattedDate = Carbon::parse($dateString)->format('mdy');
        $paddedNumber = str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        return $formattedDate.'-'.$paddedNumber.$suffix;
    }

    /**
     * Generate a document number for a dynamic incident type.
     *
     * Uses the type's configured module and suffix, falling back
     * to slug-based defaults when not set by admin.
     */
    public function generateForType(IncidentType $type, ?Carbon $date = null): string
    {
        $date = $date ?? Carbon::now();
        $module = $type->doc_number_module ?? $type->slug;
        $suffix = $type->doc_number_suffix ?? '';

        return $this->generate($module, $date, $suffix);
    }
}
