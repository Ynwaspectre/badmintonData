<?php

namespace App\Http\Controllers\API\Admin;


use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;


class PermissionController extends Controller
{
    //
    public function tree()
    {
        $user = auth()->user();
        $permissionIds=[];
        if ($user->is_super != 1) {
            $role_id = $user->role_id;
            $permissionIds=DB::table('permission_role')
                ->where('role_id',$role_id)
                ->pluck('permission_id')->toArray();
        }
        $builder = DB::table('permissions');
        if ($permissionIds){
            $builder
                ->where('parentId',0)
                ->whereIn('id',$permissionIds);
        }
        $list = $builder->get();
        $permissionData = Permission::buildTree($list); // 构建树形结构
        return ApiFormatResponse::success('获取权限成功',compact('permissionData'));
    }

}
