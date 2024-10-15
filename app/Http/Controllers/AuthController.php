<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiFormatResponse;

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
        if (!$accessToken = auth()->setTTL(24*3600*3)->attempt($credentials)) {
            return ApiFormatResponse::error('用户名或密码错误');
        }
        $user = auth()->user();
        $user->last_login_time = date('Y-m-d H:i:s');
        $user->save();
        if ($user->enable == 0) {
            return ApiFormatResponse::error('该用户已被禁用');
        }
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
        return $this->respondWithToken(auth()->refresh());
    }

    /**
     * Get the token array structure.
     *
     * @param string $token
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function respondWithToken($token)
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth()->factory()->getTTL() * 60
        ]);
    }
}
