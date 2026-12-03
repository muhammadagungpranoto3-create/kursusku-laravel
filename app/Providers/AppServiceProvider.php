<?php

namespace App\Providers;

use App\Models\User;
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
    public function boot(): void
    {
        // Tampilan pagination berbahasa Indonesia, gaya Bootstrap + tema KursusKu.
        Paginator::defaultView('vendor.pagination.kursusku');

        // UAS Project Akhir 15 - hak akses yang membedakan Admin dan Operator.
        // Dipakai di Blade (@can) untuk menyembunyikan tombol; penegakan sebenarnya
        // ada di route (middleware "admin"), jadi URL yang diketik manual tetap ditolak.
        Gate::define('delete-course', fn (User $user) => $user->isAdmin());
        Gate::define('delete-participant', fn (User $user) => $user->isAdmin());
        Gate::define('manage-staff', fn (User $user) => $user->isAdmin());
    }
}
