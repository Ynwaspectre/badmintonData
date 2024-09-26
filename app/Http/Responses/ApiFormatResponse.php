<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

class ApiFormatResponse
{
    public static function success($message = '成功', $data=[]): JsonResponse
    {
        return response()->json([
            'code' => 1,
            'message' => $message,
            'data' => $data,
        ]);
    }

    public static function error($message = '失败', $data = []): JsonResponse
    {
        return response()->json([
            'code' => 0,
            'message' => $message,
            'data' => $data,
        ],);
    }


    public static function noPermissions($message = '无权限', $statusCode = 403, $errors = []): JsonResponse
    {
        return response()->json([
            'code' => 3,
            'message' => $message,
        ]);
    }


    public static function noLogin($message = '尚未登录，请登录'): JsonResponse
    {
        return response()->json([
            'code' => 4,
            'message' => $message,
        ]);
    }
}
