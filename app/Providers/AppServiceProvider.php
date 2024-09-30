<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
        DB::listen(function ($query) {
            $sql = $query->sql;
            if (!empty($query->bindings)) {
                $bindings = array_map(function ($binding) {
                    if (is_numeric($binding)) {
                        return $binding;
                    }
                    return "'" . str_replace("'", "''", $binding) . "'";
                }, $query->bindings);
                $sql = vsprintf(str_replace('?', '%s', $sql), $bindings);
            }

            Log::info($sql, ['time' => $query->time]);
        });
    }
}
