<?php

use App\Providers\AppServiceProvider;
use App\Providers\ParserServiceProvider;
use App\Providers\RepositoryServiceProvider;
use App\Providers\ScraperConfigServiceProvider;

return [
    AppServiceProvider::class,
    ParserServiceProvider::class,
    RepositoryServiceProvider::class,
    ScraperConfigServiceProvider::class,
];
