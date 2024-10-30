<?php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Need;
use App\Models\NeedChannel;
use App\Models\NeedSource;
use App\Models\NeedType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class NeedTypeController extends Controller
{
    //
    // 显示所有需求类型
    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        // 构建查询条件
        $query = NeedType::query(); // 预加载关联的角色数据

        // 筛选条件
        if ($request->filled('code')) {
            $query->where('code', '=', "{$request->code}");
        }
        if ($request->filled('name')) {
            $query->where('name', 'like', "%{$request->name}%");
        }

        // 分页查询
        $list = $query->orderBy('created_at','desc')->paginate($pageSize, ['*'], 'page', $pageNo);
        $pageData=$list->items();
        $total=$list->total();

        return ApiFormatResponse::success('获取成功',compact('pageData','total'));
    }

    // 显示特定需求类型
    public function show($id)
    {
        $needType = NeedType::find($id);
        if (!$needType) {
            return response()->json(['message' => 'Not found'], 404);
        }
        return response()->json($needType);
    }

    // 创建新的需求类型
    public function store(Request $request)
    {
        $rules = [
            'name' => 'required|string|max:255|unique:need_type,code',
            'code' => 'required|string|max:255|unique:need_type,code',
            'description' => 'sometimes|string|max:255',
            'confirm_user_ids' => 'required|array',
            'review_user_ids' => 'required|array',
            'template_data'=>'sometimes|array',
            'enable' => 'required|boolean',
        ];

        $messages = [
            'name.unique'=>'名称必须唯一',
            'code.unique'=>'编码必须唯一',
            'name.required' => '名称为必填项',
            'code.required' => '编码为必填项',
            'confirm_user_ids.required' => '确认人 ID 为必填项',
            'confirm_user_ids.array' => '确认人 ID 必须是数组',
            'review_user_ids.required' => '评审人 ID 为必填项',
            'review_user_ids.array' => '评审人 ID 必须是数组',
            'enable.required' => '启用状态为必填项',
            'enable.boolean' => '启用状态必须是布尔值',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // 手动验证 confirm_user_ids 和 review_user_ids 是否存在于 users 表中
        $confirmUserIds = $request->input('confirm_user_ids');
        $reviewUserIds = $request->input('review_user_ids');
        $templateData=$request->input('template_data');
        if ($templateData){
            foreach ($templateData as $td){
                if ($td['type']==='m-select'){
                    if (strpos($td['content'], '#') === false) {
                       return ApiFormatResponse::error('模板数据多选的请使用#分割数据');
                    }
                }
            }
        }


        if (!User::whereIn('id', $confirmUserIds)->exists() ||
            !User::whereIn('id', $reviewUserIds)->exists()) {
            return ApiFormatResponse::error(['用户 ID 不存在或已删除']);
        }

        $validatedData = $validator->validated();



        $needType = NeedType::create($validatedData);
        return ApiFormatResponse::success('添加成功', ['data' => $needType]);
    }

    // 更新需求类型
    public function update(Request $request, $id)
    {
        $needType = NeedType::findOrFail($id);

        $rules = [
            'name' => 'sometimes|required|string|max:255',
            'code' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|string|max:255',
            'confirm_user_ids' => 'sometimes|required|array',
            'review_user_ids' => 'sometimes|required|array',
            'template_data'=>'sometimes|array',
            'enable' => 'sometimes|boolean',
        ];

        $messages = [
            'name.required' => '名称为必填项',
            'code.required' => '编码为必填项',
            'confirm_user_ids.array' => '确认人 ID 必须是数组',
            'review_user_ids.array' => '评审人 ID 必须是数组',
            'enable.boolean' => '启用状态必须是布尔值',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        // 从请求中获取数据
        $name = $request->input('name', $needType->name);
        $code = $request->input('code', $needType->code);
        $description = $request->input('description', $needType->description);
        $confirm_user_ids = $request->input('confirm_user_ids', $needType->confirm_user_ids);
        $review_user_ids = $request->input('review_user_ids', $needType->review_user_ids);
        $enable = $request->input('enable', $needType->enable);
        $template_data=$request->input('template_data', $needType->template_data);


        if ($template_data){
            foreach ($template_data as $td){
                if ($td['type']==='m-select'){
                    if (strpos($td['content'], '#') === false) {
                        return ApiFormatResponse::error('模板数据多选的请使用#分割数据');
                    }
                }
            }
        }

        // 更新数据
        $needType->name = $name;
        $needType->code = $code;
        $needType->description = $description;
        $needType->confirm_user_ids = $confirm_user_ids;
        $needType->review_user_ids = $review_user_ids;
        $needType->enable = $enable;
        $needType->template_data=$template_data;

        if ($needType->save()) {
            return ApiFormatResponse::success('更新成功');
        } else {
            return ApiFormatResponse::error('更新失败');
        }
    }

    // 删除需求类型
    public function destroy($id)
    {
        $needChannelCount = NeedChannel::where('need_type_id', $id)->count();

        if ($needChannelCount > 0) {
            return ApiFormatResponse::error('删除失败，有需求渠道正在使用这个需求类型');
        }

        $needSourceCount = NeedSource::where('need_type_id', $id)->count();

        if ($needSourceCount > 0) {
            return ApiFormatResponse::error('删除失败，有需求来源正在使用这个需求类型');
        }
        //有需求在用 也不能删除
        $needCount=Need::where('need_type_id',$id)->count();
        if ($needCount>0){
            return ApiFormatResponse::error('删除失败，有需求正在使用这个需求类型');
        }

        $needType = NeedType::findOrFail($id);
        $needType->delete();
        //校验
        return ApiFormatResponse::success('删除成功');
    }

    public function getEnableNeedTypeList()
    {
        $list = NeedType::where('enable', 1)->get();
        return ApiFormatResponse::success('获取成功',['needTypeList'=>$list]);
    }
}
