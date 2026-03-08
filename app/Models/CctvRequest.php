<?php

namespace App\Models;

use App\Enums\CctvRequestResult;
use App\Enums\CctvRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class CctvRequest extends Model implements HasMedia
{
    /** @use HasFactory<\Database\Factories\CctvRequestFactory> */
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    /**
     * Predefined case types for CCTV footage requests.
     *
     * @var list<string>
     */
    public const CASE_TYPES = [
        'Theft',
        'Robbery / Hold-up',
        'Physical Injury',
        'Vehicular Accident',
        'Hit and Run',
        'Missing / Lost Item',
        'Missing Person',
        'Missing Animal',
        'Damage to Property',
        'Malicious Mischief',
        'Estafa',
        'Carnapping',
        'Scandal',
        'Stabbing Incident',
        'Road Rage',
        'Criminal Case',
        'Illegal Parking / Obstruction',
        'Traffic Violation',
        'Other',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'doc_number',
        'request_date',
        'time',
        'case_type',
        'case_type_other',
        'requesting_party',
        'location',
        'barangay_id',
        'operator_id',
        'result',
        'remarks',
        'status',
        'csp_number',
        'approved_by',
        'approved_at',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'result' => CctvRequestResult::class,
            'status' => CctvRequestStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('cctv_request');
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->properties = $activity->properties->put('ip', request()?->ip());
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('scene_photo')->singleFile();
    }

    /**
     * Apply filters for index and export queries.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('request_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('request_date', '<=', $date))
            ->when($filters['result'] ?? null, fn (Builder $q, string $result) => $q->where('result', $result))
            ->when($filters['case_type'] ?? null, fn (Builder $q, string $caseType) => $q->where('case_type', $caseType))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->when($filters['operator_id'] ?? null, fn (Builder $q, int $id) => $q->where('operator_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(function (Builder $q) use ($search) {
                $q->where('doc_number', 'like', "%{$search}%")
                    ->orWhere('requesting_party', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('csp_number', 'like', "%{$search}%");
            }));
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
