<?php


use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Api Routes
|--------------------------------------------------------------------------
|
| Here is where you can register Api routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your Api!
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


    Route::get('need/type/index', [\App\Http\Controllers\API\PDM\NeedTypeController::class, 'index']);
    Route::post('need/type/update/{id}', [\App\Http\Controllers\API\PDM\NeedTypeController::class, 'update']);
    Route::post('need/type/store', [\App\Http\Controllers\API\PDM\NeedTypeController::class, 'store']);
    Route::post('need/type/destroy/{id}', [\App\Http\Controllers\API\PDM\NeedTypeController::class, 'destroy']);
    Route::get('need/type/getEnableNeedTypeList', [\App\Http\Controllers\API\PDM\NeedTypeController::class, 'getEnableNeedTypeList']);


    Route::get('need/channel/index', [\App\Http\Controllers\API\PDM\NeedChannelController::class, 'index']);
    Route::post('need/channel/update/{id}', [\App\Http\Controllers\API\PDM\NeedChannelController::class, 'update']);
    Route::post('need/channel/store', [\App\Http\Controllers\API\PDM\NeedChannelController::class, 'store']);
    Route::post('need/channel/destroy/{id}', [\App\Http\Controllers\API\PDM\NeedChannelController::class, 'destroy']);
    Route::get('need/channel/getNeedChannelListByTypeId', [\App\Http\Controllers\API\PDM\NeedChannelController::class, 'getNeedChannelListByTypeId']);



    Route::get('need/source/index', [\App\Http\Controllers\API\PDM\NeedSourceController::class, 'index']);
    Route::post('need/source/update/{id}', [\App\Http\Controllers\API\PDM\NeedSourceController::class, 'update']);
    Route::post('need/source/store', [\App\Http\Controllers\API\PDM\NeedSourceController::class, 'store']);
    Route::post('need/source/destroy/{id}', [\App\Http\Controllers\API\PDM\NeedSourceController::class, 'destroy']);
    Route::get('need/source/getNeedSourceListByTypeId', [\App\Http\Controllers\API\PDM\NeedSourceController::class, 'getNeedSourceListByTypeId']);



    Route::get('need/index', [\App\Http\Controllers\API\PDM\NeedController::class, 'index']);
    Route::post('need/store', [\App\Http\Controllers\API\PDM\NeedController::class, 'store']);
    Route::post('need/update/{id}', [\App\Http\Controllers\API\PDM\NeedController::class, 'update']);
    Route::post('need/destroy/{id}', [\App\Http\Controllers\API\PDM\NeedController::class, 'destroy']);
    Route::post('need/confirm/{id}', [\App\Http\Controllers\API\PDM\NeedController::class, 'confirm']);
    Route::post('need/reject/{id}', [\App\Http\Controllers\API\PDM\NeedController::class, 'reject']);
    Route::post('need/review/{id}', [\App\Http\Controllers\API\PDM\NeedController::class, 'review']);


    Route::get('product/series/getEnableSeriesList', [\App\Http\Controllers\API\PDM\ProductSeriesController::class, 'getEnableSeriesList']);
    Route::get('product/series/index', [\App\Http\Controllers\API\PDM\ProductSeriesController::class, 'index']);
    Route::post('product/series/store', [\App\Http\Controllers\API\PDM\ProductSeriesController::class, 'store']);
    Route::post('product/series/update/{id}', [\App\Http\Controllers\API\PDM\ProductSeriesController::class, 'update']);

    Route::get('product/category/getEnableCategoryList', [\App\Http\Controllers\API\PDM\ProductCategoryController::class, 'getEnableCategoryList']);
    Route::get('product/category/index', [\App\Http\Controllers\API\PDM\ProductCategoryController::class, 'index']);
    Route::post('product/category/store', [\App\Http\Controllers\API\PDM\ProductCategoryController::class, 'store']);
    Route::post('product/category/update/{id}', [\App\Http\Controllers\API\PDM\ProductCategoryController::class, 'update']);

    Route::post('product/store', [\App\Http\Controllers\API\PDM\ProductController::class, 'store']);
    Route::post('product/update/{id}', [\App\Http\Controllers\API\PDM\ProductController::class, 'update']);
    Route::get('product/index', [\App\Http\Controllers\API\PDM\ProductController::class, 'index']);
    Route::get('product/getProductDetail/{id}', [\App\Http\Controllers\API\PDM\ProductController::class, 'getProductDetail']);


    Route::get('stage_template/index', [\App\Http\Controllers\API\PDM\StageTemplateController::class, 'index']);
    Route::post('stage_template/store', [\App\Http\Controllers\API\PDM\StageTemplateController::class, 'store']);
    Route::post('stage_template/update/{id}', [\App\Http\Controllers\API\PDM\StageTemplateController::class, 'update']);
    Route::post('stage_template/destroy/{id}', [\App\Http\Controllers\API\PDM\StageTemplateController::class, 'destroy']);
    Route::get('stage_template/getEnableStageTemplate', [\App\Http\Controllers\API\PDM\StageTemplateController::class, 'getEnableStageTemplate']);


    Route::post('project/store', [\App\Http\Controllers\API\PDM\ProjectController::class, 'store']);
    Route::post('project/update/{id}', [\App\Http\Controllers\API\PDM\ProjectController::class, 'update']);
    Route::get('project/index', [\App\Http\Controllers\API\PDM\ProjectController::class, 'index']);
    Route::get('project/getProjectDetail/{id}', [\App\Http\Controllers\API\PDM\ProjectController::class, 'getProjectDetail']);
    Route::get('project/getDashboardData/{id}', [\App\Http\Controllers\API\PDM\ProjectController::class, 'getDashboardData']);
    Route::get('project/getProjectMemberData/{id}', [\App\Http\Controllers\API\PDM\ProjectController::class, 'getProjectMemberData']);
    Route::post('project/addMembers/{id}', [\App\Http\Controllers\API\PDM\ProjectController::class, 'addMembers']);
    Route::post('project/startProject/{id}', [\App\Http\Controllers\API\PDM\ProjectController::class, 'startProject']);
    Route::get('project/getMoments/{id}', [\App\Http\Controllers\API\PDM\ProjectController::class, 'getMoments']);

    Route::get('stage/getStageList/{id}', [\App\Http\Controllers\API\PDM\ProjectStageController::class, 'getStageList']);
    Route::get('stage/getStageOptions', [\App\Http\Controllers\API\PDM\ProjectStageController::class, 'getStageOptions']);
    Route::get('stage/getStageParentTaskOptions/{id}', [\App\Http\Controllers\API\PDM\ProjectStageController::class, 'getStageParentTaskOptions']);
    Route::get('stage/getStageUserOptions/{id}', [\App\Http\Controllers\API\PDM\ProjectStageController::class, 'getStageUserOptions']);
    Route::get('stage/getStageBasicInfo/{id}', [\App\Http\Controllers\API\PDM\ProjectStageController::class, 'getStageBasicInfo']);
    Route::post('stage/startStage/{id}', [\App\Http\Controllers\API\PDM\ProjectStageController::class, 'startStage']);
    Route::get('stage/getStageTasks/{id}', [\App\Http\Controllers\API\PDM\ProjectStageController::class, 'getStageTasks']);
    Route::get('stage/getStageStatistics/{id}', [\App\Http\Controllers\API\PDM\ProjectStageController::class, 'getStageStatistics']);



    Route::get('task/index', [\App\Http\Controllers\API\PDM\TaskController::class, 'index']);
    Route::post('task/store', [\App\Http\Controllers\API\PDM\TaskController::class, 'store']);
    Route::post('task/update/{id}', [\App\Http\Controllers\API\PDM\TaskController::class, 'update']);
    Route::get('task/getPriorityOptions', [\App\Http\Controllers\API\PDM\TaskController::class, 'getPriorityOptions']);
    Route::get('task/getTaskBasicInfo/{id}', [\App\Http\Controllers\API\PDM\TaskController::class, 'getTaskBasicInfo']);
    Route::get('task/logs/{id}', [\App\Http\Controllers\API\PDM\TaskController::class, 'logs']);
});

