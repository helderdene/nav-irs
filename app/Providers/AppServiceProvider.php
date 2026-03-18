<?php

namespace App\Providers;

use App\Contracts\SmsDriverInterface;
use App\Models\IncidentType;
use App\Models\User;
use App\Sms\LogSmsDriver;
use App\Sms\SemaphoreSmsDriver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsDriverInterface::class, function ($app) {
            $driver = config('sms.driver', 'log');

            return match ($driver) {
                'log' => new LogSmsDriver,
                'semaphore' => new SemaphoreSmsDriver,
                default => throw new \InvalidArgumentException("Unsupported SMS driver: {$driver}"),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();
        $this->registerGates();
    }

    /**
     * Configure the polymorphic morph map for ticketable models.
     */
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            'user' => \App\Models\User::class,
            'barangay' => \App\Models\Barangay::class,
            'operator' => \App\Models\Operator::class,
            'department' => \App\Models\Department::class,
            'cctv_request' => \App\Models\CctvRequest::class,
            'violation' => \App\Models\Violation::class,
            'accident' => \App\Models\Accident::class,
            'apprehension' => \App\Models\Apprehension::class,
            'waste_disposal' => \App\Models\WasteDisposal::class,
            'electrical_incident' => \App\Models\ElectricalIncident::class,
            'ticket' => \App\Models\Ticket::class,
            'ticket_status_history' => \App\Models\TicketStatusHistory::class,
            'sms_log' => \App\Models\SmsLog::class,
            'incident_category' => \App\Models\IncidentCategory::class,
            'incident_type' => \App\Models\IncidentType::class,
            'incident' => \App\Models\Incident::class,
        ]);
    }

    /**
     * Register authorization gates.
     */
    protected function registerGates(): void
    {
        Gate::define('create-incident', function (User $user, string $type) {
            if ($user->hasRole('viewer')) {
                return false;
            }

            $enforcerTypes = ['vio-ovr', 'vio-no-ovr', 'apprehension'];

            if ($user->hasRole('enforcer')) {
                return in_array($type, $enforcerTypes);
            }

            return $user->hasRole('admin') || $user->hasRole('operator');
        });

        Gate::define('create-dynamic-incident', function (User $user, IncidentType $type) {
            if ($user->hasRole('viewer')) {
                return false;
            }

            $allowedRoles = $type->allowed_roles ?? [];
            $userRoles = $user->getRoleNames()->toArray();

            return count(array_intersect($userRoles, $allowedRoles)) > 0;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
