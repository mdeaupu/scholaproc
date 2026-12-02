<?php

namespace App\Providers;

use App\Models\GeneratedDocument;
use App\Models\Notification;
use App\Models\ProcurementNegotiation;
use App\Models\ProcurementRequest;
use App\Models\ProcurementVerificationFile;
use App\Models\User;
use App\Observers\GeneratedDocumentObserver;
use App\Observers\NotificationObserver;
use App\Observers\ProcurementNegotiationObserver;
use App\Observers\ProcurementRequestObserver;
use App\Observers\ProcurementVerificationFileObserver;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('admin-school-only', function (User $user) {
            return $user->isSchool();
        });

        GeneratedDocument::observe(GeneratedDocumentObserver::class);
        Notification::observe(NotificationObserver::class);
        ProcurementNegotiation::observe(ProcurementNegotiationObserver::class);
        ProcurementRequest::observe(ProcurementRequestObserver::class);
        ProcurementVerificationFile::observe(ProcurementVerificationFileObserver::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
