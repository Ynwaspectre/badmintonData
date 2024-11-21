<?php
// app/Http/Controllers/Api/PDM/NeedController.php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;

use App\Models\StageTemplate;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;


class StageTemplateController extends Controller
{

    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        // 构建查询条件
        $query = StageTemplate::query(); // 预加载关联的角色数据

        // 筛选条件

        if ($request->filled('name')) {
            $query->where('name', 'like', "%{$request->name}%");
        }

        // 分页查询
        $list = $query->orderBy('created_at', 'desc')->paginate($pageSize, ['*'], 'page', $pageNo);
        $pageData = $list->items();
        $total = $list->total();

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }


    public function store(Request $request)
    {
        $rules = [
            'name' => 'required|string|max:255|unique:stage_template,name',
            'description' => 'sometimes|string|max:255',
            'item_data' => 'required|array',
        ];

        $messages = [
            'name.required' => '请输入模板名称',
            'name.string' => '模板名称必须是字符串',
            'name.max' => '模板名称最大长度为255个字符',
            'name.unique' => '模板名称已存在',
            'description.string' => '模板描述必须是字符串',
            'description.max' => '模板描述最大长度为255个字符',
            'item_data.required' => '请输入模板数据',
            'item_data.array' => '模板数据必须是数组',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }
        $validatorData = $validator->validated();
        $item_data = $validatorData['item_data'];
        if (empty($item_data)) {
            return ApiFormatResponse::error(['模板数据不能为空']);
        }

        $stageTemplate = new StageTemplate();
        $stageTemplate->name = $request->input('name');
        $stageTemplate->description = $request->input('description');
        $stageTemplate->item_data = json_encode($request->input('item_data'));
        $stageTemplate->save();
        return ApiFormatResponse::success('添加成功', ['data' => $stageTemplate]);
    }

    public function update(Request $request, $id)
    {
        $stageTemplate = StageTemplate::find($id);
        if (!$stageTemplate) {
            return ApiFormatResponse::error(['message' => '阶段模板不存在']);
        }

        // 准备校验规则和消息
        $rules = [];
        $messages = [];

        // 检查是否有传入的字段，并为每个字段准备校验规则和消息
        if ($request->has('name')) {
            $rules['name'] = 'required|string|max:255|unique:stage_template,name,' . $id;
            $messages['name.required'] = '请输入模板名称';
            $messages['name.string'] = '模板名称必须是字符串';
            $messages['name.max'] = '模板名称最大长度为255个字符';
            $messages['name.unique'] = '模板名称已存在';
        }

        if ($request->has('description')) {
            $rules['description'] = 'sometimes|string|max:255';
            $messages['description.string'] = '模板描述必须是字符串';
            $messages['description.max'] = '模板描述最大长度为255个字符';
        }

        if ($request->has('item_data')) {
            $rules['item_data'] = 'required|array';
            $messages['item_data.required'] = '请输入模板数据';
            $messages['item_data.array'] = '模板数据必须是数组';
        }

        // 执行校验
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // 更新字段
        if ($request->has('name')) {
            $stageTemplate->name = $request->input('name');
        }
        if ($request->has('description')) {
            $stageTemplate->description = $request->input('description');
        }
        if ($request->has('item_data')) {
            $stageTemplate->item_data = json_encode($request->input('item_data'));
        }
        if ($request->has('enable')) {
            $stageTemplate->enable = $request->input('enable');
        }

        $stageTemplate->save();

        return ApiFormatResponse::success('更新成功', ['data' => $stageTemplate]);
    }

    //删除
    public function destroy($id)
    {
        $stageTemplate = StageTemplate::find($id);
        if (!$stageTemplate) {
            return ApiFormatResponse::error(['message' => '阶段模板不存在']);
        }
        $stageTemplate->delete();
        return ApiFormatResponse::success('删除成功');
    }

    public function getEnableStageTemplate()
    {
        //对每个模板的item_data字段进行json_decode
        $stageTemplates = StageTemplate::where('enable', 1)->get();

        return ApiFormatResponse::success('获取成功', ['template_data' => $stageTemplates]);

    }
}
