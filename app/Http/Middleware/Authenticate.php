<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiFormatResponse;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class Authenticate extends Middleware
{
    public function handle($request, \Closure $next, ...$guards)
    {
        $path = $request->path();
        if (!in_array($path, $this->except)) {
            if (!Auth::guard()->check()) {
                return ApiFormatResponse::NoLogin();
            }
        }
        //  /api/need/type/update/41 处理下 不要参数
        $path ='/' .  preg_replace('/\/\d+$/', '', $path);

        Log::info('path:'.$path);
        //获取用户的角色 获取角色下的权限 然后判断能不能访问
        if (!in_array($path, $this->except)) {
            $user = $this->auth->user();
            if ($user->role->id != 1) {
                //非超管 校验权限
                $permissions = $user->role->permissions;
                //只选取type=INTERFACE的权限
                $permissions = $permissions->where('type', 'INTERFACE');
                //给每个path前面加/api
                $permissions = $permissions->map(function ($item) {
                    $item->path = '/api'. $item->path;
                    return $item;
                });
                $pathList = array_column($permissions->toArray(), 'path');
                if (!in_array($path, $pathList) && !in_array($path, $this->exceptInterface)) {
                    return ApiFormatResponse::noPermissions();
                }
            }
        }
        return $next($request);
    }


    protected $except = [
        '/api/auth/login',
        '/api/auth/logout'
    ];

    protected $exceptInterface = [
        '/api/user/detail',
        '/api/permission/tree',
    ];
}
