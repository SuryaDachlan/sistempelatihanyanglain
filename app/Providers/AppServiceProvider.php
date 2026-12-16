<?php

namespace App\Providers;

use App\Models\Kejuruan;
use App\Models\Pelatihan;
use App\Models\User;
use App\Support\AccessResolver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Status mode aktif harus konsisten di middleware, Gate, controller, dan view.
        $this->app->singleton(AccessResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $abilities = [
            'manage-users',
            'manage-kejuruan',
            'manage-skkni',
            'create-pelatihan',
            'delete-pelatihan',
            'edit-identitas-pelatihan',
            'tunjuk-pj',
            'kelola-penugasan',
            'kelola-pelatihan',
            'kelola-kurikulum',
            'kelola-jadwal',
            'kelola-barang',
            'kelola-siswa',
            'grade-siswa',
        ];

        foreach ($abilities as $ability) {
            // Variadic agar Gate bisa menerima argumen model maupun array asosiatif.
            Gate::define($ability, function (User $user, mixed ...$arguments) use ($ability): bool {
                return app(AccessResolver::class)->allows(
                    $user,
                    $ability,
                    $this->normalizeGateContext($arguments),
                );
            });
        }
    }

    /**
     * @param  array<int|string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function normalizeGateContext(array $arguments): array
    {
        if ($arguments === []) {
            return [];
        }

        $first = reset($arguments);

        if ($first instanceof Pelatihan) {
            return ['pelatihan' => $first];
        }

        if ($first instanceof Kejuruan) {
            return ['kejuruan' => $first];
        }

        return is_array($first) ? $first : [];
    }
}
