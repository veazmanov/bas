<?php

namespace App\Providers;

use App\Readings\ReadingLibrary;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ReadingLibrary::class, fn () => new ReadingLibrary(config('bas.readings_path'), config('bas.texts_path')));
    }

    public function boot(): void
    {
        //
    }
}
