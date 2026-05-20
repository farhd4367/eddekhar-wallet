<?php

namespace App\Providers;

use App\Events\EmployeeCreated;
use App\Events\EmployeeStatusUpdated;
use App\Listeners\LogEmployeeCreated;
use App\Listeners\LogEmployeeStatusUpdated;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        EmployeeCreated::class => [
            LogEmployeeCreated::class,
        ],
        EmployeeStatusUpdated::class => [
            LogEmployeeStatusUpdated::class,
        ],
    ];
}
