<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Mailbox\ImapMailboxClient;
use App\Services\Mailbox\MailboxClient;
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
        $this->app->bind(MailboxClient::class, ImapMailboxClient::class);
        Gate::before(fn (User $user): ?bool => $user->hasRole(UserRole::SuperAdmin->value) ? true : null);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.jsr');
    }
}
