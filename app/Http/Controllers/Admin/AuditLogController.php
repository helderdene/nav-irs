<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['causer_id', 'event', 'date_from', 'date_to']);

        $activities = Activity::query()
            ->with('causer')
            ->when($filters['causer_id'] ?? null, fn ($q, $causerId) => $q->where('causer_id', $causerId))
            ->when($filters['event'] ?? null, fn ($q, $event) => $q->where('event', $event))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Activity $activity) => [
                'id' => $activity->id,
                'log_name' => $activity->log_name,
                'event' => $activity->event,
                'description' => $activity->description,
                'causer_name' => $activity->causer?->name ?? 'System',
                'subject_type' => class_basename($activity->subject_type ?? ''),
                'subject_id' => $activity->subject_id,
                'properties' => $activity->properties->toArray(),
                'created_at' => $activity->created_at->toISOString(),
            ]);

        return Inertia::render('admin/audit-log/Index', [
            'activities' => $activities,
            'filters' => $filters,
            'users' => User::query()->select(['id', 'name'])->orderBy('name')->get(),
        ]);
    }
}
