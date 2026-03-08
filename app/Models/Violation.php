<?php

namespace App\Models;

use App\Enums\ViolationOutcome;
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

class Violation extends Model implements HasMedia
{
    /** @use HasFactory<\Database\Factories\ViolationFactory> */
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    /**
     * Predefined violation types.
     *
     * @var list<string>
     */
    public const VIOLATION_TYPES = [
        'Back Ride No Helmet',
        'Substandard Helmet',
        'No Helmet',
        'No Helmet and No License',
        'DTS',
        'Illegal Parking',
        'Double Parking',
        'One Way Violation',
        'Counterflow',
        'Obstruction',
        'No Sticker',
        'Expired Sticker',
        'No License',
        'Illegal Truck Ban',
        'Illegal Passenger Boarding',
        'No Entry',
        'Trespassing',
        'Reckless Driving',
        'Unattended Vehicle',
        'Illegal Vendor',
        'Other',
    ];

    /**
     * Predefined vehicle types.
     *
     * @var list<string>
     */
    public const VEHICLE_TYPES = [
        'Single Motor',
        'Private Vehicle (Car)',
        'Private Vehicle (SUV/Van)',
        'Tricycle',
        'E-Trike',
        'Pedicab',
        'L300/Multicab',
        'Truck',
        'PUV/Bus',
        'Bicycle',
        'E-Bike',
        'Other',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'doc_number',
        'violation_date',
        'time',
        'violation_type',
        'vehicle_type',
        'plate_number',
        'location',
        'barangay_id',
        'operator_id',
        'enforcer_name',
        'has_ovr',
        'ovr_number',
        'action_taken',
        'outcome',
        'notes',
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
            'violation_date' => 'date',
            'has_ovr' => 'boolean',
            'outcome' => ViolationOutcome::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('violation');
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->properties = $activity->properties->put('ip', request()?->ip());
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo_before')->singleFile();
        $this->addMediaCollection('photo_after')->singleFile();
        $this->addMediaCollection('ovr_photo')->singleFile();
    }

    /**
     * Apply filters for index and export queries.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('violation_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('violation_date', '<=', $date))
            ->when($filters['violation_type'] ?? null, fn (Builder $q, string $type) => $q->where('violation_type', $type))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id));
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
