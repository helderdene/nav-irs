<?php

namespace App\Services;

use App\Models\Accident;
use App\Models\Apprehension;
use App\Models\CctvRequest;
use App\Models\ElectricalIncident;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Violation;
use App\Models\WasteDisposal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class IncidentService
{
    /**
     * Type configuration mapping incident types to models, doc number modules, suffixes, and redirect routes.
     *
     * @var array<string, array{model: class-string<Model>, module: string, suffix: string, route: string}>
     */
    protected array $typeMap = [
        'request' => ['model' => CctvRequest::class, 'module' => 'cctv_request', 'suffix' => '', 'route' => 'cctv-requests.index'],
        'vio-ovr' => ['model' => Violation::class, 'module' => 'violation', 'suffix' => '-A', 'route' => 'violations.index'],
        'vio-no-ovr' => ['model' => Violation::class, 'module' => 'violation', 'suffix' => '', 'route' => 'violations.index'],
        'accident' => ['model' => Accident::class, 'module' => 'accident', 'suffix' => '-MA', 'route' => 'accidents.index'],
        'apprehension' => ['model' => Apprehension::class, 'module' => 'apprehension', 'suffix' => '-R', 'route' => 'apprehensions.index'],
        'waste' => ['model' => WasteDisposal::class, 'module' => 'waste_disposal', 'suffix' => '', 'route' => 'waste-disposals.index'],
        'electrical' => ['model' => ElectricalIncident::class, 'module' => 'electrical', 'suffix' => '-E', 'route' => 'electrical-incidents.index'],
    ];

    public function __construct(
        protected DocumentNumberService $documentNumberService,
        protected TicketService $ticketService,
    ) {}

    /**
     * Store an incident record by routing to the correct model.
     *
     * @return array{0: Model, 1: Ticket|null}
     */
    public function store(array $data, User $user): array
    {
        $type = $data['incident_type'];
        $cfg = $this->typeMap[$type];
        $modelClass = $cfg['model'];

        $payload = $this->mapPayload($type, $data, $user);

        return DB::transaction(function () use ($modelClass, $payload, $type, $data, $user) {
            /** @var Model $record */
            $record = $modelClass::create($payload);

            $this->handlePhotos($record, $type, $data);

            $ticket = null;
            if (! empty($data['source_type'])) {
                $ticket = $this->ticketService->create($record, [
                    'source_type' => $data['source_type'],
                    'reporter_name' => $data['reporter_name'] ?? null,
                    'reporter_phone' => $data['reporter_phone'] ?? null,
                ], $user);
            }

            return [$record, $ticket];
        });
    }

    /**
     * Get the redirect route name for a given incident type.
     */
    public function redirectRoute(string $type): string
    {
        return $this->typeMap[$type]['route'];
    }

    /**
     * Pre-generate document numbers for all allowed types.
     *
     * @param  list<string>  $types
     * @return array<string, string>
     */
    public function preGenerateDocNumbers(array $types): array
    {
        $numbers = [];
        $now = Carbon::now();

        foreach ($types as $type) {
            $cfg = $this->typeMap[$type];
            $numbers[$type] = $this->documentNumberService->generate(
                $cfg['module'],
                $now,
                $cfg['suffix'],
            );
        }

        return $numbers;
    }

    /**
     * Map the generic form payload to model-specific column names.
     *
     * @return array<string, mixed>
     */
    protected function mapPayload(string $type, array $data, User $user): array
    {
        $base = [
            'doc_number' => $data['doc_number'],
            'location' => $data['location'],
            'barangay_id' => $data['barangay_id'] ?? null,
            'operator_id' => $data['operator_id'],
            'time' => $data['time'] ?? null,
            'created_by' => $user->id,
        ];

        return match ($type) {
            'request' => array_merge($base, [
                'request_date' => $data['date'],
                'case_type' => $data['case_type'] ?? null,
                'case_type_other' => $data['case_type_other'] ?? null,
                'requesting_party' => $data['requesting_party'] ?? '',
                'remarks' => $data['notes'] ?? null,
                'status' => 'open',
            ]),
            'vio-ovr' => array_merge($base, [
                'violation_date' => $data['date'],
                'violation_type' => $data['violation_type'] ?? null,
                'vehicle_type' => $data['vehicle_type'] ?? null,
                'plate_number' => $data['plate_number'] ?? null,
                'enforcer_name' => $data['ctpmo_name'] ?? null,
                'has_ovr' => true,
                'ovr_number' => $data['ovr_number'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]),
            'vio-no-ovr' => array_merge($base, [
                'violation_date' => $data['date'],
                'violation_type' => $data['violation_type'] ?? null,
                'vehicle_type' => $data['vehicle_type'] ?? null,
                'plate_number' => $data['plate_number'] ?? null,
                'has_ovr' => false,
                'action_taken' => $data['action_taken'] ?? null,
                'outcome' => $data['outcome'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]),
            'accident' => array_merge($base, [
                'accident_date' => $data['date'],
                'party_type' => $data['party_type'] ?? null,
                'vehicles_involved' => $data['vehicles'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]),
            'apprehension' => array_merge($base, [
                'apprehension_date' => $data['date'],
                'violation_type' => $data['violation_type'] ?? null,
                'vehicle_type' => $data['vehicle_type'] ?? null,
                'plate_number' => $data['plate_number'] ?? null,
                'ctpmo_name' => $data['ctpmo_name'] ?? null,
                'ovr_number' => $data['ovr_number'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]),
            'waste' => array_merge($base, [
                'incident_date' => $data['date'],
                'action_taken' => $data['action_taken'] ?? null,
                'cenro_notes' => $data['cenro_notes'] ?? null,
                'cleanup_at' => $data['cleanup_datetime'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]),
            'electrical' => array_merge($base, [
                'incident_date' => $data['date'],
                'action_taken' => $data['action_taken'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]),
        };
    }

    /**
     * Handle photo uploads via Spatie MediaLibrary.
     */
    protected function handlePhotos(Model $record, string $type, array $data): void
    {
        $slotMap = [
            'request' => ['photo_scene' => 'scene_photo'],
            'vio-ovr' => ['photo_before' => 'photo_before', 'photo_after' => 'photo_after', 'photo_ovr' => 'ovr_photo'],
            'vio-no-ovr' => ['photo_before' => 'photo_before', 'photo_after' => 'photo_after'],
            'accident' => ['photo_scene' => 'photo', 'photo_ovr' => 'ovr_photo'],
            'apprehension' => ['photo_scene' => 'apprehension_photo', 'photo_ovr' => 'ovr_photo'],
            'waste' => ['photo_before' => 'photo_before', 'photo_after' => 'photo_after'],
            'electrical' => ['photo_scene' => 'photo'],
        ];

        $collections = $slotMap[$type] ?? [];

        foreach ($collections as $formKey => $collectionName) {
            if (isset($data[$formKey]) && $data[$formKey] instanceof \Illuminate\Http\UploadedFile) {
                $record->addMedia($data[$formKey])->toMediaCollection($collectionName);
            }
        }
    }
}
