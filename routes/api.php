<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
|
| 后台管理API路由
| 访问路径前缀：/api
| 这些路由用于后台管理系统，需要登录验证
|
*/

use App\Http\Controllers\API\Admin\UserController;
use App\Http\Controllers\Api\AuthController;


Route::group([
    'middleware' => ['api'],
    'prefix' => 'auth'
], function ($router) {
    Route::post('login', [AuthController::class, 'login']);
});

Route::group([
    'middleware' => ['api', 'auth:api'],
    'prefix' => 'auth'
], function ($router) {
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

    // 球员管理路由
    Route::get('player/index', [\App\Http\Controllers\Api\Badminton\MatchCenter\PlayerController::class, 'index']);
    Route::get('player/show/{id}', [\App\Http\Controllers\Api\Badminton\MatchCenter\PlayerController::class, 'show']);
    Route::post('player/store', [\App\Http\Controllers\Api\Badminton\MatchCenter\PlayerController::class, 'store']);
    Route::post('player/update/{id}', [\App\Http\Controllers\Api\Badminton\MatchCenter\PlayerController::class, 'update']);
    Route::delete('player/destroy/{id}', [\App\Http\Controllers\Api\Badminton\MatchCenter\PlayerController::class, 'destroy']);
    Route::post('player/batch-destroy', [\App\Http\Controllers\Api\Badminton\MatchCenter\PlayerController::class, 'batchDestroy']);
    Route::get('player/countries', [\App\Http\Controllers\Api\Badminton\MatchCenter\PlayerController::class, 'getCountries']);
    Route::get('player/sid/{sid}', [\App\Http\Controllers\Api\Badminton\MatchCenter\PlayerController::class, 'getBySid']);
    Route::get('player/statistics', [\App\Http\Controllers\Api\Badminton\MatchCenter\PlayerController::class, 'statistics']);

    // 赛事管理路由
    Route::get('tournament/index', [\App\Http\Controllers\Api\Badminton\MatchCenter\TournamentController::class, 'index']);
    Route::get('tournament/show/{id}', [\App\Http\Controllers\Api\Badminton\MatchCenter\TournamentController::class, 'show']);
    Route::post('tournament/store', [\App\Http\Controllers\Api\Badminton\MatchCenter\TournamentController::class, 'store']);
    Route::post('tournament/update/{id}', [\App\Http\Controllers\Api\Badminton\MatchCenter\TournamentController::class, 'update']);
    Route::delete('tournament/destroy/{id}', [\App\Http\Controllers\Api\Badminton\MatchCenter\TournamentController::class, 'destroy']);

});
