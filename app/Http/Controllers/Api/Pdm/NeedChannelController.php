<?php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Need;
use App\Models\NeedChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class NeedChannelController extends Controller
{
    /**
     * 显示所有需求渠道
     */
    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        // 构建查询条件
        $query = NeedChannel::query();
        $query->with('needType');
        // 筛选条件
        if ($request->filled('code')) {
            $query->where('code', '=', "{$request->code}");
        }
        if ($request->filled('name')) {
            $query->where('name', 'like', "%{$request->name}%");
        }

        // 分页查询
        $list = $query->orderBy('created_at', 'desc')->paginate($pageSize, ['*'], 'page', $pageNo);
        $pageData = $list->items();
        $total = $list->total();

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }

    /**
     * 显示特定需求渠道
     */
    public function show($id)
    {
        $needChannel = NeedChannel::find($id);
        if (!$needChannel) {
            return response()->json(['message' => 'Not found'], 404);
        }
        return response()->json($needChannel);
    }

    /**
     * 创建新的需求渠道
     */
    public function store(Request $request)
    {
        $rules = [
            'need_type_id' => 'required|integer',
            'code' => 'required|string|max:255|unique:need_channel,code',
            'name' => 'required|string|max:255|unique:need_channel,name',
            'description' => 'sometimes|nullable|string',
            'enable' => 'required|boolean',
        ];

        $messages = [
            'code.unique' => '渠道编码必须唯一',
            'name.unique' => '渠道名称必须唯一',
            'need_type_id.required' => '需求类型为必填项',
            'code.required' => '渠道编码为必填项',
            'name.required' => '渠道名称为必填项',
            'enable.required' => '启用状态为必填项',
            'enable.boolean' => '启用状态必须是布尔值',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        $validatedData = $validator->validated();

        $needChannel = NeedChannel::create($validatedData);
        return ApiFormatResponse::success('添加成功', ['data' => $needChannel]);
    }

    /**
     * 更新需求渠道
     */
    public function update(Request $request, $id)
    {
        $needChannel = NeedChannel::findOrFail($id);

        $rules = [
            'need_type_id' => 'sometimes|required|integer',
            'code' => 'sometimes|required|string|max:255|unique:need_channel,code,' . $id,
            'name' => 'sometimes|required|string|max:255|unique:need_channel,name,' . $id,
            'description' => 'sometimes|nullable|string',
            'enable' => 'sometimes|boolean',
        ];

        $messages = [
            'need_type_id.required' => '需求类型为必填项',
            'code.required' => '渠道编码为必填项',
            'name.required' => '渠道名称为必填项',
            'enable.required' => '启用状态为必填项',
            'enable.boolean' => '启用状态必须是布尔值',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // 从请求中获取数据
        $needChannel->need_type_id = $request->input('need_type_id', $needChannel->need_type_id);
        $needChannel->code = $request->input('code', $needChannel->code);
        $needChannel->name = $request->input('name', $needChannel->name);
        $needChannel->description = $request->input('description', $needChannel->description);
        $needChannel->enable = $request->input('enable', $needChannel->enable);

        if ($needChannel->save()) {
            return ApiFormatResponse::success('更新成功');
        } else {
            return ApiFormatResponse::error('更新失败');
        }
    }

    /**
     * 删除需求渠道
     */
    public function destroy($id)
    {
        //有需求在用 也不能删除
        $needCount=Need::where('need_channel_id',$id)->count();
        if ($needCount>0){
            return ApiFormatResponse::error('删除失败，有需求正在使用这个需求渠道');
        }

        $needChannel = NeedChannel::findOrFail($id);
        $needChannel->delete();
        return ApiFormatResponse::success('删除成功');
    }

    public function getNeedChannelListByTypeId(Request $request)
    {
        $need_type_id=$request->input('need_type_id');
        // 获取需求来源列表
        $needChannels = NeedChannel::where('need_type_id', $need_type_id)
            ->select(['id','name'])
            ->where('enable',1)->get();

        if ($needChannels->isEmpty()) {
            return ApiFormatResponse::success('没有找到相关的需求来源', [], 404);
        }

        return ApiFormatResponse::success('获取成功', ['list' => $needChannels]);
    }
}
