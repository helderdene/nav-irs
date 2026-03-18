<?php

namespace App\Console\Commands;

use App\Models\Accident;
use App\Models\Apprehension;
use App\Models\CctvRequest;
use App\Models\ElectricalIncident;
use App\Models\Incident;
use App\Models\IncidentType;
use App\Models\Violation;
use App\Models\WasteDisposal;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Facades\Activity;

class MigrateIncidents extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:incidents
        {--dry-run : Preview migration without changing data}
        {--type= : Migrate specific type only (slug)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate historical data from 7 legacy incident tables to the unified incidents table';

    /**
     * Get the type configuration for all 7 legacy incident types.
     *
     * @return array<string, array{model: class-string<Model>, date_column: string, notes_column: string, morph_alias: string, filter: ?\Closure, mapCustomFields: \Closure, mediaMap: array<string, string>}>
     */
    protected function getTypeConfigs(): array
    {
        return [
            'vio-ovr' => [
                'model' => Violation::class,
                'date_column' => 'violation_date',
                'notes_column' => 'notes',
                'morph_alias' => 'violation',
                'filter' => fn ($q) => $q->where('has_ovr', true),
                'mapCustomFields' => fn ($r) => [
                    'violation_type' => $r->violation_type,
                    'vehicle_type' => $r->vehicle_type,
                    'plate_number' => $r->plate_number,
                    'enforcer_name' => $r->enforcer_name,
                    'ovr_number' => $r->ovr_number,
                ],
                'mediaMap' => [
                    'photo_before' => 'photo_before',
                    'photo_after' => 'photo_after',
                    'ovr_photo' => 'photo_ovr',
                ],
            ],
            'vio-no-ovr' => [
                'model' => Violation::class,
                'date_column' => 'violation_date',
                'notes_column' => 'notes',
                'morph_alias' => 'violation',
                'filter' => fn ($q) => $q->where('has_ovr', false),
                'mapCustomFields' => fn ($r) => [
                    'violation_type' => $r->violation_type,
                    'vehicle_type' => $r->vehicle_type,
                    'plate_number' => $r->plate_number,
                    'action_taken' => $r->action_taken,
                    'outcome' => $r->getRawOriginal('outcome'),
                ],
                'mediaMap' => [
                    'photo_before' => 'photo_before',
                    'photo_after' => 'photo_after',
                ],
            ],
            'accident' => [
                'model' => Accident::class,
                'date_column' => 'accident_date',
                'notes_column' => 'notes',
                'morph_alias' => 'accident',
                'filter' => null,
                'mapCustomFields' => fn ($r) => [
                    'party_type' => $r->getRawOriginal('party_type'),
                    'vehicles_involved' => $r->vehicles_involved,
                    'ovr_number' => $r->ovr_number,
                ],
                'mediaMap' => [
                    'photo' => 'photo_scene',
                    'ovr_photo' => 'photo_ovr',
                ],
            ],
            'apprehension' => [
                'model' => Apprehension::class,
                'date_column' => 'apprehension_date',
                'notes_column' => 'notes',
                'morph_alias' => 'apprehension',
                'filter' => null,
                'mapCustomFields' => fn ($r) => [
                    'violation_type' => $r->violation_type,
                    'vehicle_type' => $r->vehicle_type,
                    'plate_number' => $r->plate_number,
                    'ctpmo_name' => $r->ctpmo_name,
                    'ovr_number' => $r->ovr_number,
                ],
                'mediaMap' => [
                    'apprehension_photo' => 'photo_scene',
                    'ovr_photo' => 'photo_ovr',
                ],
            ],
            'request' => [
                'model' => CctvRequest::class,
                'date_column' => 'request_date',
                'notes_column' => 'remarks',
                'morph_alias' => 'cctv_request',
                'filter' => null,
                'mapCustomFields' => fn ($r) => [
                    'case_type' => $r->case_type,
                    'case_type_other' => $r->case_type_other,
                    'requesting_party' => $r->requesting_party,
                    'result' => $r->getRawOriginal('result'),
                    'status' => $r->getRawOriginal('status'),
                    'csp_number' => $r->csp_number,
                    'approved_by' => $r->approved_by,
                    'approved_at' => $r->approved_at?->toDateString(),
                ],
                'mediaMap' => [
                    'scene_photo' => 'photo_scene',
                ],
            ],
            'waste' => [
                'model' => WasteDisposal::class,
                'date_column' => 'incident_date',
                'notes_column' => 'notes',
                'morph_alias' => 'waste_disposal',
                'filter' => null,
                'mapCustomFields' => fn ($r) => [
                    'action_taken' => $r->action_taken,
                    'cenro_notes' => $r->cenro_notes,
                    'cleanup_at' => $r->cleanup_at?->format('Y-m-d'),
                ],
                'mediaMap' => [
                    'photo_before' => 'photo_before',
                    'photo_after' => 'photo_after',
                ],
            ],
            'electrical' => [
                'model' => ElectricalIncident::class,
                'date_column' => 'incident_date',
                'notes_column' => 'notes',
                'morph_alias' => 'electrical_incident',
                'filter' => null,
                'mapCustomFields' => fn ($r) => [
                    'action_taken' => $r->action_taken,
                ],
                'mediaMap' => [
                    'photo' => 'photo_scene',
                ],
            ],
        ];
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $typeConfigs = $this->getTypeConfigs();
        $typeFilter = $this->option('type');

        if ($typeFilter && ! isset($typeConfigs[$typeFilter])) {
            $this->error("Unknown type: {$typeFilter}. Valid types: ".implode(', ', array_keys($typeConfigs)));

            return self::FAILURE;
        }

        $slugsToProcess = $typeFilter ? [$typeFilter] : array_keys($typeConfigs);

        if ($this->option('dry-run')) {
            return $this->handleDryRun($slugsToProcess, $typeConfigs);
        }

        return $this->handleMigration($slugsToProcess, $typeConfigs);
    }

    /**
     * Handle the dry-run mode: display counts without changing data.
     *
     * @param  list<string>  $slugs
     * @param  array<string, array<string, mixed>>  $typeConfigs
     */
    protected function handleDryRun(array $slugs, array $typeConfigs): int
    {
        $this->info('DRY RUN -- No data will be changed.');
        $this->newLine();

        $rows = [];

        foreach ($slugs as $slug) {
            $config = $typeConfigs[$slug];
            $query = $config['model']::withTrashed();

            if ($config['filter']) {
                $query = ($config['filter'])($query);
            }

            $oldCount = $query->count();
            $incidentType = IncidentType::where('slug', $slug)->first();
            $newCount = $incidentType
                ? Incident::withTrashed()->where('incident_type_id', $incidentType->id)->count()
                : 0;

            $rows[] = [$slug, $oldCount, $newCount, $oldCount - $newCount];
        }

        $this->table(
            ['Type', 'Old Records', 'Already Migrated', 'To Migrate'],
            $rows,
        );

        return self::SUCCESS;
    }

    /**
     * Handle the actual data migration within a transaction.
     *
     * @param  list<string>  $slugs
     * @param  array<string, array<string, mixed>>  $typeConfigs
     */
    protected function handleMigration(array $slugs, array $typeConfigs): int
    {
        $this->info('Starting incident migration...');

        DB::transaction(function () use ($slugs, $typeConfigs) {
            Activity::withoutLogs(function () use ($slugs, $typeConfigs) {
                foreach ($slugs as $slug) {
                    $this->migrateType($slug, $typeConfigs[$slug]);
                }
            });
        });

        $this->newLine();
        $this->verify($slugs, $typeConfigs);

        $this->newLine();
        $this->info('Migration complete.');

        return self::SUCCESS;
    }

    /**
     * Migrate all records for a single incident type.
     *
     * @param  array<string, mixed>  $config
     */
    protected function migrateType(string $slug, array $config): void
    {
        $incidentType = IncidentType::where('slug', $slug)->firstOrFail();

        $this->info("Migrating {$slug}...");

        $query = $config['model']::withTrashed();

        if ($config['filter']) {
            $query = ($config['filter'])($query);
        }

        $oldToNew = [];
        $migrated = 0;
        $skipped = 0;

        $query->chunk(200, function ($records) use ($incidentType, $config, &$oldToNew, &$migrated, &$skipped) {
            foreach ($records as $record) {
                if (Incident::withTrashed()->where('doc_number', $record->doc_number)->exists()) {
                    $skipped++;

                    continue;
                }

                $incident = new Incident;
                $incident->incident_type_id = $incidentType->id;
                $incident->doc_number = $record->doc_number;
                $incident->date = $record->{$config['date_column']};
                $incident->time = $record->time;
                $incident->location = $record->location;
                $incident->barangay_id = $record->barangay_id;
                $incident->operator_id = $record->operator_id;
                $incident->notes = $record->{$config['notes_column']};
                $incident->created_by = $record->created_by;
                $incident->custom_fields = ($config['mapCustomFields'])($record);
                $incident->created_at = $record->created_at;
                $incident->updated_at = $record->updated_at;
                $incident->deleted_at = $record->deleted_at;

                $incident->timestamps = false;
                $incident->save();

                $oldToNew[$record->id] = $incident->id;
                $migrated++;
            }
        });

        $this->line("  Migrated: {$migrated}, Skipped: {$skipped}");

        $this->updateTickets($config['morph_alias'], $oldToNew);
        $this->updateMedia($config['morph_alias'], $oldToNew, $config['mediaMap']);
        $this->updateActivityLog($config['morph_alias'], $oldToNew);
    }

    /**
     * Update ticket morph references from old model to incident.
     *
     * @param  array<int, int>  $oldToNew
     */
    protected function updateTickets(string $morphAlias, array $oldToNew): void
    {
        foreach ($oldToNew as $oldId => $newId) {
            DB::table('tickets')
                ->where('ticketable_type', $morphAlias)
                ->where('ticketable_id', $oldId)
                ->update([
                    'ticketable_type' => 'incident',
                    'ticketable_id' => $newId,
                ]);
        }
    }

    /**
     * Update media records with new model references and slot custom property.
     *
     * @param  array<int, int>  $oldToNew
     * @param  array<string, string>  $mediaMap
     */
    protected function updateMedia(string $morphAlias, array $oldToNew, array $mediaMap): void
    {
        foreach ($oldToNew as $oldId => $newId) {
            foreach ($mediaMap as $oldCollection => $newSlot) {
                $mediaRows = DB::table('media')
                    ->where('model_type', $morphAlias)
                    ->where('model_id', $oldId)
                    ->where('collection_name', $oldCollection)
                    ->get();

                foreach ($mediaRows as $row) {
                    $customProperties = json_decode($row->custom_properties, true) ?? [];
                    $customProperties['slot'] = $newSlot;

                    DB::table('media')
                        ->where('id', $row->id)
                        ->update([
                            'model_type' => 'incident',
                            'model_id' => $newId,
                            'collection_name' => 'photos',
                            'custom_properties' => json_encode($customProperties),
                        ]);
                }
            }
        }
    }

    /**
     * Update activity_log entries with new subject references and log_name.
     *
     * @param  array<int, int>  $oldToNew
     */
    protected function updateActivityLog(string $morphAlias, array $oldToNew): void
    {
        foreach ($oldToNew as $oldId => $newId) {
            DB::table('activity_log')
                ->where('subject_type', $morphAlias)
                ->where('subject_id', $oldId)
                ->update([
                    'log_name' => 'incident',
                    'subject_type' => 'incident',
                    'subject_id' => $newId,
                ]);
        }
    }

    /**
     * Run post-migration verification: compare old table counts vs new incident counts.
     *
     * @param  list<string>  $slugs
     * @param  array<string, array<string, mixed>>  $typeConfigs
     */
    protected function verify(array $slugs, array $typeConfigs): void
    {
        $this->info('Verification:');

        $rows = [];
        $hasMismatch = false;

        foreach ($slugs as $slug) {
            $config = $typeConfigs[$slug];
            $query = $config['model']::withTrashed();

            if ($config['filter']) {
                $query = ($config['filter'])($query);
            }

            $oldCount = $query->count();
            $incidentType = IncidentType::where('slug', $slug)->first();
            $newCount = Incident::withTrashed()
                ->where('incident_type_id', $incidentType->id)
                ->count();

            $status = $oldCount === $newCount ? 'OK' : 'MISMATCH';

            if ($oldCount !== $newCount) {
                $hasMismatch = true;
            }

            $rows[] = [$slug, $oldCount, $newCount, $status];
        }

        $this->table(
            ['Type', 'Old Count', 'New Count', 'Status'],
            $rows,
        );

        if ($hasMismatch) {
            $this->error('Verification found count mismatches!');
        } else {
            $this->info('All counts match. Migration verified.');
        }
    }
}
