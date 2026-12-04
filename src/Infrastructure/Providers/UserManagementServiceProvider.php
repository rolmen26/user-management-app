<?php

namespace UserManagement\Infrastructure\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\ServiceProvider;
use UserManagement\Domain\Interfaces\PasswordHasher;
use UserManagement\Domain\Interfaces\UniqueEmailResolver;
use UserManagement\Domain\Repository\PersonRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Infrastructure\Persistence\Eloquent\Repositories\PersonEloquentRepository;
use UserManagement\Infrastructure\Persistence\Eloquent\Repositories\UserEloquentRepository;
use UserManagement\Infrastructure\Persistence\PostgresUniqueEmailResolver;
use UserManagement\Infrastructure\Security\LaravelPasswordHasher;
use UserManagement\Shared\Domain\Interfaces\Clock;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;
use UserManagement\Shared\Infrastructure\Persistence\LaravelTransactionManager;
use UserManagement\Shared\Infrastructure\Time\SystemClock;

/**
 * Registra las dependencias del módulo.
 */
class UserManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerShared();
        $this->registerRepositories();
        $this->registerAdapters();
    }

    private function registerShared(): void
    {
        $this->app->singleton(Clock::class, SystemClock::class);
        $this->app->bind(TransactionManager::class, LaravelTransactionManager::class);
    }

    private function registerRepositories(): void
    {
        $this->app->singleton(UserRepository::class, UserEloquentRepository::class);
        $this->app->singleton(PersonRepository::class, PersonEloquentRepository::class);
    }

    private function registerAdapters(): void
    {
        $this->app->singleton(PasswordHasher::class, LaravelPasswordHasher::class);

        $this->app->bind(UniqueEmailResolver::class, fn (Application $app) => new PostgresUniqueEmailResolver(
            $app->make(ConnectionInterface::class),
            (string) config('user_management.email_domain'),
        ));
    }
}
