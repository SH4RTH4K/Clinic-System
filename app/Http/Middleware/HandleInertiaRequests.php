<?php

namespace App\Http\Middleware;

use App\Models\ClinicSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;
use Spatie\Permission\Models\Permission;
use Throwable;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'locale' => app()->getLocale(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'warning' => fn () => $request->session()->get('warning'),
                'error' => fn () => $request->session()->get('error'),
                'importResults' => fn () => $request->session()->get('importResults'),
                'download_backup' => fn () => $request->session()->get('download_backup'),
                'catalog_bundle_report' => fn () => $request->session()->get('catalog_bundle_report'),
            ],
            'auth' => [
                'user' => $request->user(),
                'permissions' => function () use ($request): array {
                    $user = $request->user();
                    if (! $user) {
                        return [];
                    }

                    if ($user->is_active && $user->hasRole('Super Admin')) {
                        return Permission::query()
                            ->where('guard_name', 'web')
                            ->pluck('name')
                            ->merge($user->getAllPermissions()->pluck('name'))
                            ->unique()
                            ->values()
                            ->all();
                    }

                    return $user->getAllPermissions()->pluck('name')->values()->all();
                },
                'roles' => $request->user() ? $request->user()->getRoleNames()->values()->all() : [],
            ],
            'systemAlerts' => function () use ($request): array {
                $user = $request->user();
                if (! $user || ! $user->hasRole('Super Admin')) {
                    return ['pending_migrations' => 0];
                }

                try {
                    if (! Schema::hasTable('migrations')) {
                        return ['pending_migrations' => count(glob(database_path('migrations/*.php')) ?: [])];
                    }

                    $total = count(glob(database_path('migrations/*.php')) ?: []);
                    $applied = (int) DB::table('migrations')->distinct()->count('migration');

                    return [
                        'pending_migrations' => max(0, $total - $applied),
                    ];
                } catch (Throwable) {
                    return ['pending_migrations' => 0];
                }
            },
            'clinic' => function () {
                $settings = ClinicSetting::query()->first();
                $locale = app()->getLocale();
                $nameEn = $settings?->clinic_name_en ?? config('app.name', 'RemediQ Clinic');
                $nameBn = $settings?->clinic_name_bn ?? null;
                $activeName = ($locale === 'bn' && ! empty($nameBn)) ? $nameBn : $nameEn;

                return [
                    'name' => $activeName,
                    'name_en' => $nameEn,
                    'name_bn' => $nameBn,
                    'practice_type' => $settings?->practice_type ?? 'homeopathy',
                    'logo_url' => $settings?->logo_path ? route('clinic.logo') : null,
                    'favicon_url' => $settings?->favicon_path ? route('clinic.favicon') : null,
                ];
            },
        ];
    }
}
