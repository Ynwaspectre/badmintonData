<?php

namespace App\Http\Controllers\Api\Admin;


use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;


class RoleController extends Controller
{
    //
    public function index(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'code' => 'sometimes|string|max:50|unique:sys_roles,code',
            'name' => 'sometimes|string|max:50|unique:sys_roles,name',
            'enable' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }


        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        // 构建查询条件
        $query = Role::query();

        // 筛选条件
        if ($request->filled('code')) {
            $query->where('code', 'like', "%{$request->code}%");
        }
        if ($request->filled('name')) {
            $query->where('name', 'like', "%{$request->name}%");
        }
        if ($request->filled('enable')) {
            $query->where('enable', $request->enable);
        }

        // 分页查询
        $roles = $query->with('permissions')->orderBy('id', 'asc')->paginate($pageSize, ['*'], 'page', $pageNo);
        $total = $roles->total();

        $pageData = $roles->map(function ($role) {
            $permissionIds = $role->permissions->pluck('id');
            $role->permissionIds=$permissionIds;
            return $role;
        });

        return ApiFormatResponse::success('角色列表获取成功', compact('pageData', 'total'));
    }

    public function getEnableRoles()
    {
        $roles = Role::where('enable', 1)->get();
        return ApiFormatResponse::success('获取成功',compact('roles'));
    }


    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        // 验证请求数据
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:50|unique:sys_roles,name,' . $role->id,
            'code' => 'sometimes|string|max:50|unique:sys_roles,code,' . $role->id,
        ]);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // 更新角色信息
        $role->name = $request->input('name', $role->name);
        $role->code = $request->input('code', $role->code);
        $role->save();

        // 处理权限关联
        $permissionIds = $request->input('permissionIds', []);

        // 删除旧的权限关联
        $role->permissions()->detach();

        // 附加新的权限关联
        $role->permissions()->attach($permissionIds);

        return ApiFormatResponse::success('更新成功');
    }


    public function store(Request $request)
    {
        // 验证请求数据
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:50|unique:sys_roles',
            'code' => 'required|string|max:50|unique:sys_roles',
            'permissionIds' => 'sometimes|array',
        ]);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // 创建新角色
        $role = Role::create([
            'name' => $request->name,
            'code' => $request->code,
        ]);

        // 处理权限关联
        $permissionIds = $request->input('permissionIds', []);

        // 附加权限关联
        if (!empty($permissionIds)) {
            $role->permissions()->attach($permissionIds);
        }

        return ApiFormatResponse::success('新增成功');
    }


    public function detail()
    {

    }
}
