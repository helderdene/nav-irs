<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Map of FQCN to morph alias for all models in enforceMorphMap.
     *
     * @var array<string, string>
     */
    private array $morphMap = [
        'App\\Models\\User' => 'user',
        'App\\Models\\Barangay' => 'barangay',
        'App\\Models\\Operator' => 'operator',
        'App\\Models\\Department' => 'department',
        'App\\Models\\CctvRequest' => 'cctv_request',
        'App\\Models\\Violation' => 'violation',
        'App\\Models\\Accident' => 'accident',
        'App\\Models\\Apprehension' => 'apprehension',
        'App\\Models\\WasteDisposal' => 'waste_disposal',
        'App\\Models\\ElectricalIncident' => 'electrical_incident',
        'App\\Models\\Ticket' => 'ticket',
        'App\\Models\\TicketStatusHistory' => 'ticket_status_history',
        'App\\Models\\SmsLog' => 'sms_log',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'model_has_roles' => 'model_type',
            'model_has_permissions' => 'model_type',
            'activity_log' => ['subject_type', 'causer_type'],
        ];

        foreach ($tables as $table => $columns) {
            if (! is_array($columns)) {
                $columns = [$columns];
            }

            foreach ($columns as $column) {
                foreach ($this->morphMap as $fqcn => $alias) {
                    DB::table($table)
                        ->where($column, $fqcn)
                        ->update([$column => $alias]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'model_has_roles' => 'model_type',
            'model_has_permissions' => 'model_type',
            'activity_log' => ['subject_type', 'causer_type'],
        ];

        foreach ($tables as $table => $columns) {
            if (! is_array($columns)) {
                $columns = [$columns];
            }

            foreach ($columns as $column) {
                foreach ($this->morphMap as $fqcn => $alias) {
                    DB::table($table)
                        ->where($column, $alias)
                        ->update([$column => $fqcn]);
                }
            }
        }
    }
};
