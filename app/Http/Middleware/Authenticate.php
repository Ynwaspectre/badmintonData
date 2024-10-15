<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiFormatResponse;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Support\Facades\Auth;

class Authenticate extends Middleware
{
    public function handle($request, \Closure $next, ...$guards)
    {
        $path=$request->path();
        if (!in_array($path,$this->except)){
            if (!Auth::guard()->check()) {
                return ApiFormatResponse::NoLogin();
            }
        }

        return $next($request);
    }


    protected $except=[
        'api/auth/login',
        'api/auth/logout'
    ];
}
