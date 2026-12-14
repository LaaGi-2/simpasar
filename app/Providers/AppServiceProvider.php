<?php

namespace App\Providers;

use Modules\Auth\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'App\\Models\\User' => User::class,
        ]);

        // Markup paginasi sederhana (distyle di public/assets/simpasar.css), bukan varian Tailwind.
        Paginator::useBootstrapFour();

        // Kolom timestamp berbahasa Indonesia: dibuat_pada & diperbarui_pada.
        Blueprint::macro('jejak', function (bool $denganPembaruan = true) {
            /** @var Blueprint $this */
            $this->timestamp('dibuat_pada')->nullable()->useCurrent();
            if ($denganPembaruan) {
                $this->timestamp('diperbarui_pada')->nullable()->useCurrent()->useCurrentOnUpdate();
            }
        });

        // Super Admin lolos semua Gate/permission (role dari Spatie).
        Gate::before(fn ($user) => $user->hasRole('super_admin') ? true : null);
    }
}
