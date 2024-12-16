<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiFormatResponse;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class Authenticate extends Middleware
{
    public function handle($request, \Closure $next, ...$guards)
    {
        $path = $request->path();
        $path ='/' .  preg_replace('/\/\d+$/', '', $path);

        //获取用户的角色 获取角色下的权限 然后判断能不能访问
        if (!in_array($path, $this->except)) {
            if (!Auth::guard()->check()) {
                return ApiFormatResponse::NoLogin();
            }
            $user = $this->auth->user();

            // JWT token会自动处理过期时间，在config/jwt.php中配置
            // 'ttl' => env('JWT_TTL', 60), // token有效期为60分钟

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
            $this->logRequest($request,$user);
        } else {
            //登录 登出操作
        }

        return $next($request);
    }

    protected function logRequest(Request $request,$user)
    {
        // 记录请求信息到日志
        $logMessage = sprintf(
            'Route Accessed:User %s, Method: %s, URI: %s, IP: %s,params: %s',
            $user->realname,
            $request->method(),
            $request->path(),
            $request->ip(),
            json_encode($request->all())
        );
        Log::info($logMessage);
    }

    protected $except = [
        '/api/auth/login',
        '/api/auth/logout'
    ];

    protected $exceptInterface = [
        '/api/user/detail',
        '/api/auth/login',
        '/api/auth/logout',
        '/api/permission/tree',
    ];
}
