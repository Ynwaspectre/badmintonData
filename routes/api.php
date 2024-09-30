<?php


use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

use App\Http\Controllers\API\Admin\UserController;
use App\Http\Controllers\AuthController;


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


    Route::get('need/type/index', [\App\Http\Controllers\API\PDM\NeedTypeController::class, 'index']);
    Route::post('need/type/update/{id}', [\App\Http\Controllers\API\PDM\NeedTypeController::class, 'update']);
    Route::post('need/type/store', [\App\Http\Controllers\API\PDM\NeedTypeController::class, 'store']);
    Route::post('need/type/destroy/{id}', [\App\Http\Controllers\API\PDM\NeedTypeController::class, 'destroy']);
});
