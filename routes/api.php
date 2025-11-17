<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
|
| 后台管理API路由，需要认证
| 访问路径前缀：/api/admin
| 这些路由用于后台管理系统，需要登录验证
|
*/

use App\Http\Controllers\API\Admin\UserController;
use App\Http\Controllers\Api\AuthController;


Route::group([
    'middleware' => ['api', 'auth:api'],
    'prefix' => 'auth'
], function ($router) {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::post('me', [AuthController::class, 'me']);
});


Route::group([
    'middleware' => ['api', 'auth:api'],
], function ($router) {

    Route::post('/upload', [\App\Http\Controllers\API\Admin\FileController::class, 'upload']);
    Route::get('file/index', [\App\Http\Controllers\API\Admin\FileController::class, 'index']);
    Route::get('file/getUploadedImages', [\App\Http\Controllers\API\Admin\FileController::class, 'getUploadedImages']);
    Route::get('file/getUploadedAttachments', [\App\Http\Controllers\API\Admin\FileController::class, 'getUploadedAttachments']);


    Route::get('user/detail', [UserController::class, 'detail']);
    Route::get('user/index', [UserController::class, 'index']);
    Route::post('user/update/{id}', [UserController::class, 'update']);
    Route::post('user/store', [UserController::class, 'store']);
    Route::get('user/getEnableUsers', [UserController::class, 'getEnableUsers']);


    Route::get('role/index', [\App\Http\Controllers\API\Admin\RoleController::class, 'index']);
    Route::post('role/update/{id}', [\App\Http\Controllers\API\Admin\RoleController::class, 'update']);
    Route::post('role/store', [\App\Http\Controllers\API\Admin\RoleController::class, 'store']);
    Route::get('role/getEnableRoles', [\App\Http\Controllers\API\Admin\RoleController::class, 'getEnableRoles']);

    Route::post('permission/destroy/{id}', [\App\Http\Controllers\API\Admin\PermissionController::class, 'destroy']);
    Route::post('permission/update/{id}', [\App\Http\Controllers\API\Admin\PermissionController::class, 'update']);
    Route::get('permission/button/{id}', [\App\Http\Controllers\API\Admin\PermissionController::class, 'button']);
    Route::get('permission/tree', [\App\Http\Controllers\API\Admin\PermissionController::class, 'tree']);
    Route::get('permission/menuTree', [\App\Http\Controllers\API\Admin\PermissionController::class, 'menuTree']);
    Route::post('permission/store', [\App\Http\Controllers\API\Admin\PermissionController::class, 'store']);
    Route::get('permission/validateMenu', [\App\Http\Controllers\API\Admin\PermissionController::class, 'validateMenu']);


    // 比赛管理接口
    Route::get('match/index', [\App\Http\Controllers\Api\Badminton\MatchCenter\MatchController::class, 'index']);
    Route::get('match/show/{id}', [\App\Http\Controllers\Api\Badminton\MatchCenter\MatchController::class, 'show']);
    Route::post('match/store', [\App\Http\Controllers\Api\Badminton\MatchCenter\MatchController::class, 'store']);
    Route::post('match/update/{id}', [\App\Http\Controllers\Api\Badminton\MatchCenter\MatchController::class, 'update']);
    Route::post('match/destroy/{id}', [\App\Http\Controllers\Api\Badminton\MatchCenter\MatchController::class, 'destroy']);

});
