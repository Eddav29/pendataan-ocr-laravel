<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Support\DokumentasiRute;
use Carbon\CarbonImmutable;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityRequirement;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();
        Model::preventLazyLoading(! $this->app->isProduction());

        RateLimiter::for(
            'login',
            static fn (Request $request): Limit => Limit::perMinute(30)
                ->by((string) $request->ip()),
        );
        RateLimiter::for('lupa-kata-sandi', static function (Request $request): Limit {
            $email = $request->input('email');
            $kunci = (is_string($email) ? Str::lower($email) : '').'|'.(string) $request->ip();

            return Limit::perHour(3)->by($kunci);
        });
        RateLimiter::for('reauth', static function (Request $request): Limit {
            $user = $request->user();
            $key = $user instanceof User
                ? (string) $user->id_user
                : (string) $request->ip();

            return Limit::perMinute(5)->by($key);
        });
        RateLimiter::for(
            'ocr',
            static fn (Request $request): Limit => Limit::perMinutes(10, 10)
                ->by((string) $request->ip()),
        );
        RateLimiter::for(
            'pendataan-publik',
            static fn (Request $request): Limit => Limit::perMinutes(15, 5)
                ->by((string) $request->ip()),
        );

        if (class_exists(Scramble::class)) {
            Scramble::configure()
                ->routes(fn (Route $route): bool => DokumentasiRute::termasuk($route))
                ->withDocumentTransformers(function (OpenApi $document): void {
                    $document->info->title = (string) config('scramble.info.title');

                    $document->components->addSecurityScheme(
                        'sessionCookie',
                        SecurityScheme::apiKey('cookie', 'laravel_session')
                            ->as('sessionCookie')
                            ->setDescription('Cookie sesi autentikasi aplikasi.'),
                    );
                    $document->components->addSecurityScheme(
                        'csrfToken',
                        SecurityScheme::apiKey('header', 'X-CSRF-TOKEN')
                            ->as('csrfToken')
                            ->setDescription('Token CSRF untuk permintaan selain GET.'),
                    );

                    foreach ($document->paths as $path) {
                        foreach ($path->operations as $operation) {
                            $requirements = ['sessionCookie' => []];

                            if (strtoupper($operation->method) !== 'GET') {
                                $requirements['csrfToken'] = [];
                            }

                            $operation->security = [
                                new SecurityRequirement($requirements),
                            ];
                        }
                    }
                });

            Gate::define(
                'viewApiDocs',
                fn (?User $user = null): bool => $this->app->environment(['local', 'testing']),
            );
        }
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

        Password::defaults(fn (): Password => Password::min(8));
    }
}
