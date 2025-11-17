<?php

namespace App\Http\Controllers\Api\Admin;


use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Permission;
use App\Models\User;
use App\Support\TreeBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;


class PermissionController extends Controller
{
    //
    public function tree(Request $request)
    {
        $user = auth()->user();
        $role_id = $user->role_id;

        $query = Permission::query();
        $query
            ->where('enable', 1)
            ->whereIn('type',['MENU','BUTTON'])
            ->orderBy('order');

        if ($role_id == 1) {
            $list = $query->get();
        } else {
            $permissionIds = DB::table('sys_permission_role')
                ->where('role_id', $role_id)
                ->pluck('permission_id')
                ->toArray();

            // 如果存在权限 ID 列表，则在查询中添加 whereIn 条件
            if (!empty($permissionIds)) {
                $query->whereIn('id', $permissionIds);
            }

            $list = $query->get();
        }

        $permissionData = TreeBuilder::buildTree($list, 'id', 'parentId'); // 构建树形结构
        return ApiFormatResponse::success('获取权限成功', compact('permissionData'));
    }


    public function menuTree(Request $request)
    {
        $query = Permission::query();
        $query->where('enable', 1)
            ->orderBy('order');

        //如果传入了type 不为空 则只查询type为INTERFACE的权限
        if ($request->has('type')) {
            $types=explode(',', $request->input('type'));
            $query->whereIn('type', $types);
        }

        $list = $query->get();
        $permissionData = TreeBuilder::buildTree($list, 'id', 'parentId'); // 构建树形结构
        return ApiFormatResponse::success('获取权限成功', compact('permissionData'));
    }


    public function button(Request $request, $parentId)
    {
        // 验证 parentId 是否存在
        if (!is_numeric($parentId)) {
            return ApiFormatResponse::error('parentId类型错误');
        }

        // 获取 type 为 BUTTON 且 parentId 匹配的权限
        $buttons = Permission::where('type', 'BUTTON')
            ->where('parentId', $parentId)
            ->get();

        return ApiFormatResponse::success('获取成功', $buttons);
    }


    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|nullable|string|max:255',
            'code' => 'sometimes|nullable|string|max:50|unique:sys_permissions,code,' . $id,
            'type' => 'sometimes|nullable|string|max:255',
            'parentId' => 'sometimes|nullable|integer|exists:sys_permissions,id',
            'path' => 'sometimes|nullable|string|max:255',
            'redirect' => 'sometimes|nullable|string|max:255',
            'icon' => 'sometimes|nullable|string|max:255',
            'component' => 'sometimes|nullable|string|max:255',
            'layout' => 'sometimes|nullable|string|max:255',
            'keepAlive' => 'sometimes|nullable|boolean',
            'method' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string|max:255',
            'show' => 'sometimes|nullable|boolean',
            'enable' => 'sometimes|nullable|boolean',
            'order' => 'sometimes|nullable|integer',
        ]);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        $permission = Permission::findOrFail($id);

        // 更新权限信息
        $permission->name = $request->input('name', $permission->name);
        $permission->code = $request->input('code', $permission->code);
        $permission->type = $request->input('type', $permission->type);
        $permission->parentId = $request->input('parentId', $permission->parentId);
        $permission->path = $request->input('path', $permission->path);
        $permission->redirect = $request->input('redirect', $permission->redirect);
        $permission->icon = $request->input('icon', $permission->icon);
        $permission->component = $request->input('component', $permission->component);
        $permission->layout = $request->input('layout', $permission->layout);
        $permission->keepAlive = $request->input('keepAlive', $permission->keepAlive);
        $permission->method = $request->input('method', $permission->method);
        $permission->description = $request->input('description', $permission->description);
        $permission->show = $request->input('show', $permission->show);
        $permission->enable = $request->input('enable', $permission->enable);
        $permission->order = $request->input('order', $permission->order);

        $permission->save();

        return ApiFormatResponse::success('更新成功');
    }


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:sys_permissions',
            'type' => 'required|string|max:255',
            'parentId' => 'nullable|integer|exists:sys_permissions,id',
            'path' => 'nullable|string|max:255',
            'redirect' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:255',
            'component' => 'nullable|string|max:255',
            'layout' => 'nullable|string|max:255',
            'keepAlive' => 'nullable|boolean',
            'method' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255',
            'show' => 'nullable|boolean',
            'enable' => 'nullable|boolean',
            'order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // 创建一个新的权限
        $permission = new Permission();
        $permission->name = $request->input('name');
        $permission->code = $request->input('code');
        $permission->type = $request->input('type');
        $permission->parentId = $request->input('parentId');
        $permission->path = $request->input('path');
        $permission->redirect = $request->input('redirect');
        $permission->icon = $request->input('icon');
        $permission->component = $request->input('component');
        $permission->layout = $request->input('layout');
        $permission->keepAlive = $request->input('keepAlive');
        $permission->method = $request->input('method');
        $permission->description = $request->input('description');
        $permission->show = $request->input('show');
        $permission->enable = $request->input('enable');
        $permission->order = $request->input('order');

        // 保存权限到数据库
        if ($permission->save()) {
            return ApiFormatResponse::success('权限添加成功', $permission);
        } else {
            return ApiFormatResponse::error('权限添加失败');
        }
    }


    public function validateMenu(Request $request)
    {
        $path = $request->input('path');

        // 验证 path 参数是否提供
        if (!$path) {
            return ApiFormatResponse::error('路径参数未提供');
        }

        // 检查 permissions 表中是否存在该 path
        $exists = Permission::where('path', $path)->exists();

        // 返回检查结果
        if ($exists) {
            return ApiFormatResponse::success('路径已存在', ['hasMenu' => true]);
        } else {
            return ApiFormatResponse::success('路径不存在', ['hasMenu' => false]);
        }
    }


    public function destroy($id)
    {
        // 验证请求
        $validator = Validator::make(['id' => $id], [
            'id' => 'required|exists:sys_permissions,id',
        ]);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // 找到权限
        $permission = Permission::findOrFail($id);

        // 删除权限与角色的关联
        $permission->roles()->detach();

        // 删除权限
        if ($permission->delete()) {
            return ApiFormatResponse::success('权限已删除');
        } else {
            return ApiFormatResponse::error('权限删除失败');
        }
    }

}
