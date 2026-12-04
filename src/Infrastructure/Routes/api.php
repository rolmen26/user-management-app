<?php

use Illuminate\Support\Facades\Route;
use UserManagement\Infrastructure\Http\Controllers\Auth\ForgotPasswordController;
use UserManagement\Infrastructure\Http\Controllers\Auth\LoginController;
use UserManagement\Infrastructure\Http\Controllers\Auth\LogoutController;
use UserManagement\Infrastructure\Http\Controllers\Auth\ResetPasswordController;
use UserManagement\Infrastructure\Http\Controllers\Dashboard\GetDashboardMetricsController;
use UserManagement\Infrastructure\Http\Controllers\Me\GetMenuController;
use UserManagement\Infrastructure\Http\Controllers\Me\GetProfileController;
use UserManagement\Infrastructure\Http\Controllers\Me\UpdateProfileController;
use UserManagement\Infrastructure\Http\Controllers\Persons\CreatePersonController;
use UserManagement\Infrastructure\Http\Controllers\Persons\DeletePersonController;
use UserManagement\Infrastructure\Http\Controllers\Persons\GetPersonController;
use UserManagement\Infrastructure\Http\Controllers\Persons\ListPersonsController;
use UserManagement\Infrastructure\Http\Controllers\Persons\UpdatePersonController;
use UserManagement\Infrastructure\Http\Controllers\Users\CreateUserController;
use UserManagement\Infrastructure\Http\Controllers\Users\DeleteUserController;
use UserManagement\Infrastructure\Http\Controllers\Users\GetUserController;
use UserManagement\Infrastructure\Http\Controllers\Users\ImportUsersController;
use UserManagement\Infrastructure\Http\Controllers\Users\ListUsersController;
use UserManagement\Infrastructure\Http\Controllers\Users\RevokeUserSessionsController;
use UserManagement\Infrastructure\Http\Controllers\Users\UnblockUserController;
use UserManagement\Infrastructure\Http\Controllers\Users\UpdateUserController;
use UserManagement\Infrastructure\Http\Middleware\AuthenticateWithSessionToken;
use UserManagement\Infrastructure\Http\Middleware\RequireAdmin;

Route::middleware('api')
    ->prefix('api/v1')
    ->group(function (): void {
        // Públicas (con límite de intentos).
        Route::prefix('auth')->group(function (): void {
            Route::post('/login', LoginController::class)->middleware('throttle:auth-login');
            Route::post('/password/forgot', ForgotPasswordController::class)->middleware('throttle:auth-password');
            Route::post('/password/reset', ResetPasswordController::class)->middleware('throttle:auth-password');
        });

        // Autenticadas.
        Route::middleware(AuthenticateWithSessionToken::class)->group(function (): void {
            Route::post('/auth/logout', LogoutController::class);

            Route::get('/me', GetProfileController::class);
            Route::patch('/me', UpdateProfileController::class);
            Route::get('/me/menu', GetMenuController::class);

            // El dueño puede ver su propio registro; el caso de uso lo valida.
            Route::get('/users/{userId}', GetUserController::class)->whereNumber('userId');

            // Solo administradores.
            Route::middleware(RequireAdmin::class)->group(function (): void {
                Route::get('/dashboard/metrics', GetDashboardMetricsController::class);

                Route::get('/users', ListUsersController::class);
                Route::post('/users', CreateUserController::class);
                Route::post('/users/import', ImportUsersController::class);

                Route::prefix('/users/{userId}')->whereNumber('userId')->group(function (): void {
                    Route::patch('/', UpdateUserController::class);
                    Route::delete('/', DeleteUserController::class);
                    Route::post('/unblock', UnblockUserController::class);
                    Route::post('/sessions/revoke', RevokeUserSessionsController::class);
                });

                Route::get('/persons', ListPersonsController::class);
                Route::post('/persons', CreatePersonController::class);

                Route::prefix('/persons/{personId}')->whereNumber('personId')->group(function (): void {
                    Route::get('/', GetPersonController::class);
                    Route::patch('/', UpdatePersonController::class);
                    Route::delete('/', DeletePersonController::class);
                });
            });
        });
    });
