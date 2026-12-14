<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\ExtracurricularJournal;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Policies\ExtracurricularJournalPolicy;
use App\Policies\TeachingJournalPolicy;
use App\Services\SchoolBrandingService;
use Illuminate\Pagination\Paginator;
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
    public function boot(SchoolBrandingService $brandingService): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(TeachingJournal::class, TeachingJournalPolicy::class);
        Gate::policy(ExtracurricularJournal::class, ExtracurricularJournalPolicy::class);

        Gate::define('role-admin', fn (User $user): bool => $user->role === UserRole::Admin);
        Gate::define('role-kepsek', fn (User $user): bool => $user->role === UserRole::Kepsek);
        Gate::define('role-guru', fn (User $user): bool => $user->role === UserRole::Guru);
        Gate::define('role-pembina', fn (User $user): bool => $user->role === UserRole::Pembina);
        Gate::define('role-guru-or-pembina', fn (User $user): bool => in_array($user->role, [UserRole::Guru, UserRole::Pembina], true));
        Gate::define('role-admin-or-kepsek', fn (User $user): bool => in_array($user->role, [UserRole::Admin, UserRole::Kepsek], true));

        $brandingService->applyToAdminLte();
    }
}
