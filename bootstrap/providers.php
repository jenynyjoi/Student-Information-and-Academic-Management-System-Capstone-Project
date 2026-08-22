<?php

use App\Providers\AppServiceProvider;
use App\Providers\QueryProfilerServiceProvider;
use App\Providers\SchoolSettingsServiceProvider;

return [
    AppServiceProvider::class,
    SchoolSettingsServiceProvider::class,
    QueryProfilerServiceProvider::class,
];
