<?php

namespace App\Http\Controllers\Api\Badminton\MatchCenter;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * 比赛数据控制器
 * 处理羽毛球比赛相关的业务逻辑
 */
class MatchController extends Controller
{
    /**
     * 获取比赛列表（前端公开接口）
     */
    public function list(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        // TODO: 实现比赛列表查询逻辑
        // 示例返回
        $pageData = [];
        $total = 0;

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }

    /**
     * 获取比赛详情（前端公开接口）
     */
    public function detail($id)
    {
        // TODO: 实现比赛详情查询逻辑
        
        return ApiFormatResponse::success('获取成功', ['match' => []]);
    }

    /**
     * 获取比赛列表（后台管理接口）
     */
    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        // TODO: 实现比赛列表查询逻辑，包含更多管理字段
        
        $pageData = [];
        $total = 0;

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }

    /**
     * 获取指定比赛详情（后台管理接口）
     */
    public function show($id)
    {
        // TODO: 实现比赛详情查询逻辑
        
        return ApiFormatResponse::success('获取成功', ['match' => []]);
    }

    /**
     * 创建比赛（后台管理接口）
     */
    public function store(Request $request)
    {
        $rules = [
            'title' => 'required|string|max:100',
            'match_date' => 'required|date',
            'location' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string',
            'status' => 'sometimes|integer|in:0,1',
        ];

        $messages = [
            'title.required' => '比赛标题为必填项',
            'match_date.required' => '比赛日期为必填项',
            'match_date.date' => '比赛日期格式不正确',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        $validatedData = $validator->validated();

        // TODO: 实现创建比赛逻辑
        // $match = Match::create($validatedData);

        return ApiFormatResponse::success('创建成功', ['match' => $validatedData]);
    }

    /**
     * 更新比赛（后台管理接口）
     */
    public function update(Request $request, $id)
    {
        $rules = [
            'title' => 'sometimes|string|max:100',
            'match_date' => 'sometimes|date',
            'location' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string',
            'status' => 'sometimes|integer|in:0,1',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // TODO: 实现更新比赛逻辑
        // $match = Match::findOrFail($id);
        // $match->update($validator->validated());

        return ApiFormatResponse::success('更新成功');
    }

    /**
     * 删除比赛（后台管理接口）
     */
    public function destroy($id)
    {
        // TODO: 实现删除比赛逻辑
        // $match = Match::findOrFail($id);
        // $match->delete();

        return ApiFormatResponse::success('删除成功');
    }
}

