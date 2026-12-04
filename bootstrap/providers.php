<?php

use App\Providers\AppServiceProvider;
use UserManagement\Infrastructure\Providers\UserManagementServiceProvider;

return [
    AppServiceProvider::class,
    UserManagementServiceProvider::class,
];
