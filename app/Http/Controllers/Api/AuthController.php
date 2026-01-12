<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */


    /**
     * Get a JWT via given credentials.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function login()
    {
        $credentials = request(['username', 'password']);
        if (!$accessToken = auth()->attempt($credentials)) {
            return ApiFormatResponse::error('用户名或密码错误');
        }
        
        /** @var \App\Models\User $user */
        $user = auth()->user();
        
        // Check if user is disabled before updating login time
        if (!$user->enable) {
            return ApiFormatResponse::error('该用户已被禁用');
        }
        
        $user->last_login_time = date('Y-m-d H:i:s');
        $user->save();
        
        return ApiFormatResponse::success('登录成功', compact('accessToken'));
    }

    /**
     * Get the authenticated User.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        return response()->json(auth()->user());
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        auth()->logout();
        return ApiFormatResponse::success('退出成功');
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        return ApiFormatResponse::success('刷新成功', [
            'accessToken' => auth()->refresh()
        ]);
    }
}
