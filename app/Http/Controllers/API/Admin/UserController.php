<?php

namespace App\Http\Controllers\API\Admin;


use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;


class UserController extends Controller
{
    //
    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        // 构建查询条件
        $query = User::query()->with('role'); // 预加载关联的角色数据

        // 筛选条件
        if ($request->filled('realname')) {
            $query->where('realname', 'like', "%{$request->realname}%");
        }
        if ($request->filled('username')) {
            $query->where('username', 'like', "%{$request->username}%");
        }
        if ($request->filled('work_code')) {
            $query->where('work_code', $request->work_code); // 精准搜索工号
        }
        if ($request->filled('enable')) {
            $query->where('enable', $request->enable);
        }

        // 分页查询
        $users = $query->orderBy('created_at','desc')->paginate($pageSize, ['*'], 'page', $pageNo);
        $pageData=$users->items();
        $total=$users->total();

        return ApiFormatResponse::success('获取成功',compact('pageData','total'));
    }

    public function store(Request $request)
    {
        $rules = [
            'username' => 'required|string|max:50|unique:users|starts_with:uid',
            'password' => 'required|string|min:8',
            'realname' => 'required|string|max:10',
            'role_id' => 'required|integer|exists:roles,id',
            'work_code' => 'unique:users|required|string|max:50',
            'gender' => 'sometimes|in:1,2',
            'avatar_url' => 'sometimes|string|max:255',
            'enable' => 'required|boolean',
        ];

        $messages = [
            'username.required' => '用户名必须填写',
            'username.string' => '用户名必须是字符串',
            'username.max' => '用户名不能超过50个字符',
            'username.unique' => '用户名已存在',
            'username.starts_with' => '用户名必须以"uid"开头',
            'password.required' => '密码必须填写',
            'password.string' => '密码必须是字符串',
            'password.min' => '密码至少8个字符',
            'realname.required' => '真实姓名必须填写',
            'realname.string' => '真实姓名必须是字符串',
            'realname.max' => '真实姓名不能超过10个字符',
            'role_id.required' => '角色ID必须填写',
            'role_id.integer' => '角色ID必须是整数',
            'role_id.exists' => '角色ID不存在',
            'work_code.required' => '工号必须填写',
            'work_code.unique' => '工号已存在',
            'work_code.string' => '工号必须是字符串',
            'work_code.max' => '工号不能超过50个字符',
            'gender.in' => '性别必须是1或2',
            'avatar_url.string' => '头像地址必须是字符串',
            'avatar_url.max' => '头像地址不能超过255个字符',
            'enable.required' => '启用状态必须填写',
            'enable.boolean' => '启用状态必须是布尔值',
        ];
        try {
            $validator = Validator::make($request->all(), $rules, $messages);
            if ($validator->fails()) {
                return ApiFormatResponse::error($validator->errors()->all(),);
            }
            $data = $validator->validated(); // 使用已验证的数据

            // 如果 avatar_url 为空，生成默认头像
            if (empty($data['avatar_url'])) {
                $data['avatar_url'] = getGravatarUrl( $data['username']);
            }

            // 设置性别的默认值
            $user = User::create($data);
            return ApiFormatResponse::success('新增成功');
        } catch (\Exception $e) {
            return ApiFormatResponse::error($e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        try{
            $rules = [
                'username' => 'sometimes|required|string|max:50',
                'password' => 'sometimes|required|string|min:8',
                'realname' => 'sometimes|required|string|max:10',
                'role_id' => 'sometimes|required|integer|exists:roles,id',
                'work_code' => 'sometimes|required|string|max:50',
                'gender' => 'sometimes|in:1,2',
                'avatar_url' => 'sometimes|string|max:255',
                'enable' => 'sometimes|required|boolean',
            ];

            $messages = [
                'username.required' => '用户名必须填写',
                'username.string' => '用户名必须是字符串',
                'username.max' => '用户名不能超过50个字符',
                'password.required' => '密码必须填写',
                'password.string' => '密码必须是字符串',
                'password.min' => '密码至少8个字符',
                'realname.required' => '真实姓名必须填写',
                'realname.string' => '真实姓名必须是字符串',
                'realname.max' => '真实姓名不能超过10个字符',
                'role_id.required' => '角色ID必须填写',
                'role_id.integer' => '角色ID必须是整数',
                'role_id.exists' => '角色ID不存在',
                'work_code.required' => '工号必须填写',
                'work_code.string' => '工号必须是字符串',
                'work_code.max' => '工号不能超过50个字符',
                'gender.in' => '性别必须是1或2',
                'avatar_url.string' => '头像地址必须是字符串',
                'avatar_url.max' => '头像地址不能超过255个字符',
                'enable.required' => '启用状态必须填写',
                'enable.boolean' => '启用状态必须是布尔值',
            ];

            $validator = Validator::make($request->all(), $rules, $messages);

            if ($validator->fails()) {
               return ApiFormatResponse::error($validator->errors()->all());
            }

            $user = User::findOrFail($id);

            // 只更新提供的字段
            $user->username = $request->filled('username') ? $request->username : $user->username;
            $user->realname = $request->filled('realname') ? $request->realname : $user->realname;
            $user->role_id = $request->filled('role_id') ? $request->role_id : $user->role_id;
            $user->work_code = $request->filled('work_code') ? $request->work_code : $user->work_code;
            $user->gender = $request->filled('gender') ? $request->gender : $user->gender;
            $user->avatar_url = $request->filled('avatar_url') ? $request->avatar_url : $user->avatar_url;
            $user->enable = $request->filled('enable') ? $request->enable : $user->enable;

            // 如果密码字段被传递，则更新密码
            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            $user->save();
        }
        catch (\Exception $e){
           return ApiFormatResponse::error($e->getMessage());
        }
        return ApiFormatResponse::success('更新成功');
    }



    public function detail()
    {
        $userInfo = auth()->user()->load('role');;
        return ApiFormatResponse::success('success',compact('userInfo'));
    }


    //获取用户 同名用户后缀加工号
    public function getEnableUsers()
    {
        // 获取启用状态的用户列表
        $users = User::where('enable', 1)->where('id','<>',1)
            ->select(['id','realname','avatar_url'])
            ->get();

        // 创建一个数组来存储用户的名字和工作码
        $usersWithNames = $users->keyBy('realname')->mapWithKeys(function ($user) {
            return [$user->realname => $user->work_code];
        });

        // 创建一个数组来存储最终的用户信息
        $processedUsers = [];

        foreach ($users as $user) {
            // 检查是否有同名用户
            if ($usersWithNames->has($user->realname) && $usersWithNames[$user->realname] !== $user->work_code) {
                // 如果有同名用户，添加后缀
                $user->realname .= '【' . $user->work_code . '】';
            }
            // 添加到最终数组
            $processedUsers[] = $user;
        }
        // 返回成功响应
        return ApiFormatResponse::success('获取成功', ['users' => $processedUsers]);
    }
}
