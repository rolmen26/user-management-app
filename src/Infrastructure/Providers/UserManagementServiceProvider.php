<?php

namespace UserManagement\Infrastructure\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use UserManagement\Application\Config\SecuritySettings;
use UserManagement\Application\Query\UserQuery;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Interfaces\AuthEventRecorder;
use UserManagement\Domain\Interfaces\PasswordHasher;
use UserManagement\Domain\Interfaces\TokenGenerator;
use UserManagement\Domain\Interfaces\UniqueEmailResolver;
use UserManagement\Domain\Repository\PersonRepository;
use UserManagement\Domain\Repository\SessionRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Session\SessionLifetime;
use UserManagement\Infrastructure\Audit\EloquentAuditLogger;
use UserManagement\Infrastructure\Audit\EloquentAuthEventRecorder;
use UserManagement\Infrastructure\Persistence\Eloquent\Queries\EloquentUserQuery;
use UserManagement\Infrastructure\Persistence\Eloquent\Repositories\PersonEloquentRepository;
use UserManagement\Infrastructure\Persistence\Eloquent\Repositories\SessionEloquentRepository;
use UserManagement\Infrastructure\Persistence\Eloquent\Repositories\UserEloquentRepository;
use UserManagement\Infrastructure\Persistence\PostgresUniqueEmailResolver;
use UserManagement\Infrastructure\Security\LaravelPasswordHasher;
use UserManagement\Infrastructure\Security\RandomTokenGenerator;
use UserManagement\Shared\Domain\Interfaces\Clock;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;
use UserManagement\Shared\Infrastructure\Persistence\LaravelTransactionManager;
use UserManagement\Shared\Infrastructure\Time\SystemClock;

/**
 * Registra dependencias, rutas y límites de solicitudes del módulo.
 */
class UserManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerShared();
        $this->registerSettings();
        $this->registerRepositories();
        $this->registerQueries();
        $this->registerAdapters();
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        $this->registerRateLimiters();
    }

    private function registerShared(): void
    {
        $this->app->singleton(Clock::class, SystemClock::class);
        $this->app->bind(TransactionManager::class, LaravelTransactionManager::class);
    }

    private function registerSettings(): void
    {
        $this->app->singleton(SecuritySettings::class, fn (Application $app) => new SecuritySettings(
            maxFailedAttempts: (int) config('user_management.max_failed_attempts'),
            sessionLifetime: new SessionLifetime(
                idleMinutes: (int) config('user_management.session.idle_minutes'),
                absoluteMinutes: (int) config('user_management.session.absolute_minutes'),
                touchIntervalSeconds: (int) config('user_management.session.touch_interval_seconds'),
            ),
        ));
    }

    private function registerRepositories(): void
    {
        $this->app->singleton(UserRepository::class, UserEloquentRepository::class);
        $this->app->singleton(PersonRepository::class, PersonEloquentRepository::class);
        $this->app->singleton(SessionRepository::class, SessionEloquentRepository::class);
    }

    private function registerQueries(): void
    {
        $this->app->bind(UserQuery::class, EloquentUserQuery::class);
    }

    private function registerAdapters(): void
    {
        $this->app->singleton(PasswordHasher::class, LaravelPasswordHasher::class);
        $this->app->singleton(TokenGenerator::class, RandomTokenGenerator::class);
        $this->app->bind(AuthEventRecorder::class, EloquentAuthEventRecorder::class);
        $this->app->bind(AuditLogger::class, EloquentAuditLogger::class);

        $this->app->bind(UniqueEmailResolver::class, fn (Application $app) => new PostgresUniqueEmailResolver(
            $app->make(ConnectionInterface::class),
            (string) config('user_management.email_domain'),
        ));
    }

    /**
     * Define los límites de solicitudes del login y la recuperación de contraseña.
     */
    private function registerRateLimiters(): void
    {
        RateLimiter::for('auth-login', fn (Request $request) => [
            Limit::perMinute(10)->by('login-ip:'.$request->ip()),
            Limit::perMinute(5)->by('login-id:'.mb_strtolower((string) $request->input('identifier')).'|'.$request->ip()),
        ]);
    }
}
