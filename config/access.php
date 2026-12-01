<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Permission registry
|--------------------------------------------------------------------------
| Every key is a resource, every value its abilities. Permission names are
| "{resource}.{ability}", e.g. "user.update". Run `php artisan permissions:sync`
| (also done by the seeder) after changing this file.
|
| Resource policies extend App\Policies\ResourcePolicy and only declare the
| resource key. Add new resources here when you add a Filament resource.
*/

$crud = ['view_any', 'view', 'create', 'update', 'delete', 'delete_any'];

return [

    'permissions' => [
        'user' => [...$crud, 'reset_mfa'],
        'role' => $crud,
        'authentication_log' => ['view_any', 'view'],
        'activity' => ['view_any', 'view'],
        'settings' => ['manage'],
        'system' => ['view_health', 'view_horizon', 'view_backups'],
    ],

];
