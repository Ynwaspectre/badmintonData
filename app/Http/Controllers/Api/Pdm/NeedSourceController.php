<?php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Need;
use App\Models\NeedSource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NeedSourceController extends Controller
{
    /**
     * 显示所有需求来源
     */
    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        // 构建查询条件
        $query = NeedSource::query();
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
     * 创建新的需求来源
     */
    public function store(Request $request)
    {
        $rules = [
            'need_type_id' => 'required|integer',
            'code' => 'required|string|max:255|unique:need_source,code',
            'name' => 'required|string|max:255|unique:need_source,name',
            'description' => 'sometimes|nullable|string',
            'enable' => 'required|boolean',
        ];

        $messages = [
            'code.unique' => '来源编码必须唯一',
            'name.unique' => '来源名称必须唯一',
            'need_type_id.required' => '需求类型为必填项',
            'code.required' => '来源编码为必填项',
            'name.required' => '来源名称为必填项',
            'enable.required' => '启用状态为必填项',
            'enable.boolean' => '启用状态必须是布尔值',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        $validatedData = $validator->validated();

        $NeedSource = NeedSource::create($validatedData);
        return ApiFormatResponse::success('添加成功', ['data' => $NeedSource]);
    }

    /**
     * 更新需求来源
     */
    public function update(Request $request, $id)
    {
        $NeedSource = NeedSource::findOrFail($id);

        $rules = [
            'need_type_id' => 'sometimes|required|integer',
            'code' => 'sometimes|required|string|max:255|unique:need_source,code,' . $id,
            'name' => 'sometimes|required|string|max:255|unique:need_source,name,' . $id,
            //description 字段可以为空 为什么空字符串不通过
            'description' => 'sometimes|nullable|string',
            'enable' => 'sometimes|boolean',
        ];

        $messages = [
            'need_type_id.required' => '需求类型为必填项',
            'code.required' => '来源编码为必填项',
            'name.required' => '来源名称为必填项',
            'enable.required' => '启用状态为必填项',
            //空字符串不行吗
            'enable.boolean' => '启用状态必须是布尔值',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // 从请求中获取数据
        $NeedSource->need_type_id = $request->input('need_type_id', $NeedSource->need_type_id);
        $NeedSource->code = $request->input('code', $NeedSource->code);
        $NeedSource->name = $request->input('name', $NeedSource->name);
        $NeedSource->description = $request->input('description', $NeedSource->description);
        $NeedSource->enable = $request->input('enable', $NeedSource->enable);

        if ($NeedSource->save()) {
            return ApiFormatResponse::success('更新成功');
        } else {
            return ApiFormatResponse::error('更新失败');
        }
    }

    /**
     * 删除需求来源
     */
    public function destroy($id)
    {
        //有需求在用 也不能删除
        $needCount=Need::where('need_source_id',$id)->count();
        if ($needCount>0){
            return ApiFormatResponse::error('删除失败，有需求正在使用这个需求来源');
        }

        $NeedSource = NeedSource::findOrFail($id);
        $NeedSource->delete();
        return ApiFormatResponse::success('删除成功');
    }


    public function getNeedSourceListByTypeId(Request $request)
    {
        $need_type_id=$request->input('need_type_id');
        // 获取需求来源列表
        $needSources = NeedSource::where('need_type_id', $need_type_id)
            ->select(['id','name'])
            ->where('enable',1)->get();

        if ($needSources->isEmpty()) {
            return ApiFormatResponse::success('没有找到相关的需求来源', [], 404);
        }

        return ApiFormatResponse::success('获取成功', ['list' => $needSources]);
    }

}
