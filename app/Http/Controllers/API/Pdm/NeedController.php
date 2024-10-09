<?php
// app/Http/Controllers/API/PDM/NeedController.php

namespace App\Http\Controllers\API\PDM;

use App\Events\NeedStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\File;
use App\Models\Need;
use App\Models\NeedItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class NeedController extends Controller
{
    /**
     * 显示所有需求
     */
    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        $user = auth()->user();
        $user_id = $user->id;
        $query = Need::query();
        //关联needType的时候筛选
        $query->with(['needLogs.user', 'createUser', 'item_data', 'reviewUser', 'confirmUser', 'rejectUser', 'stopUser', 'needType', 'needChannel', 'needSource']);

        $query->where(function ($query1) use ($user_id) {
            $query1->whereHas('needType', function ($typeQuery) use ($user_id) {
                $typeQuery->whereRaw('FIND_IN_SET(?, need_type.review_user_ids)', [$user_id])
                    ->orWhereRaw('FIND_IN_SET(?, need_type.confirm_user_ids)', [$user_id]);
            })
                ->orWhere('create_user_id', $user_id);
        });

        $query->where('is_delete', 0);
        if ($request->filled('number')) {
            $query->where('number', 'like', "{$request->number}%");
        }
        if ($request->filled('status')) {
            $query->where('status', '=', "{$request->status}");
        }
        if ($request->filled('range')) {
            $range = $request->input('range');
            $query->where('target_date', '>=', date('Y-m-d', $range[0] / 1000));
            $query->where('target_date', '<=', date('Y-m-d', $range[1] / 1000));
        }
        $list = $query->orderBy('created_at', 'desc')->paginate($pageSize, ['*'], 'page', $pageNo);
        // 遍历分页结果，添加 status_name 字段
        //创建个service 把这里面的封装下
        $needs = $list->getCollection()->transform(function ($need) {
            $need->status_name = $need->status_name; // 调用访问器
            if (isset($need->item_data)) {
                foreach ($need->item_data as $index => $item) {
                    if (isset($item['target_date'])) {
                        $need->item_data[$index]['target_date'] = strtotime($item['target_date']) * 1000;
                    }
                    $item->price = [$item->estimated_price_low, $item->estimated_price_high];
                    //need_item里的 files_ids转换成previewFileList 包含id,name，和original_name和file_path  其中file_path 我要全路径
                    $previewFileList = [];
                    //file_ids是逗号分割的
                    $file_ids = $item->file_ids ? explode(',', $item->file_ids) : [];

                    foreach ($file_ids as $file_id) {
                        $file = File::find($file_id);
                        $previewFileList[] = [
                            'id' => $file->id,
                            'name' => $file->original_name,
                            'url' => asset(Storage::url($file->file_path)),
                        ];
                    }
                    $item->previewFileList = $previewFileList;
                }
            }
            $confirmUsers = User::whereIn('id', $need->needType->confirm_user_ids)->get()->toArray();
            $confirmUsers = array_column($confirmUsers, 'realname');
            $confirmUsers = implode(',', $confirmUsers);
            $reviewUsers = User::whereIn('id', $need->needType->review_user_ids)->get()->toArray();
            $reviewUsers = array_column($reviewUsers, 'realname');
            $reviewUsers = implode(',', $reviewUsers);
            $need->confirmUsers = $confirmUsers;
            $need->reviewUsers = $reviewUsers;

            $need->reviewFileList = [];
            if ($need->review_file_ids) {
                $reviewFileList = [];
                $reviewFile_ids = explode(',', $need->review_file_ids);
                foreach ($reviewFile_ids as $file_id) {
                    $file = File::find($file_id);
                    $reviewFileList[] = [
                        'id' => $file->id,
                        'name' => $file->original_name,
                        'url' => asset(Storage::url($file->file_path)),
                        'extension'=>$file->extension
                    ];
                }
                $need->reviewFileList = $reviewFileList;
            }

            return $need;
        });

        $pageData = $needs;
        $total = $list->total();

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }


    /**
     * 创建新的需求
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $rules = [
            'name' => 'required|string|max:255',
            'need_type_id' => 'required|integer',
            'need_channel_id' => 'required|integer',
            'need_source_id' => 'required|integer',
            'target_date' => 'required|integer',
            'brand' => 'required|string|max:255',
            'item_data' => 'sometimes|array',
            'description' => 'sometimes|nullable|string',
            // 添加其他字段的验证规则...
        ];

        $messages = [
            'name.required' => '名称为必填项',
            'name.string' => '名称必须是字符串',
            'name.max' => '名称不能超过255个字符',
            'need_type_id.required' => '需求类型为必填项',
            'need_type_id.integer' => '需求类型必须是整数',
            'need_channel_id.required' => '需求渠道为必填项',
            'need_channel_id.integer' => '需求渠道必须是整数',
            'need_source_id.required' => '需求来源为必填项',
            'need_source_id.integer' => '需求来源必须是整数',
            'create_user_id.integer' => '创建人必须是整数',
            'target_date.required' => '目标日期为必填项',
            'brand.required' => '品牌为必填项',
            'brand.string' => '品牌必须是字符串',
            'brand.max' => '品牌不能超过255个字符',
            'item_data.array' => '明细数据必须是数组',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        $validatorData = $validator->validated();

        //对校验的数据进行校验
        $item_data = $validatorData['item_data'];
        if (empty($item_data)) {
            return ApiFormatResponse::error('请选择需求子项数据');
        }
        foreach ($item_data as $index => &$ida) {
            $index++;
            if (empty($ida['content'])) {
                return ApiFormatResponse::error("第{$index}行子数据缺少需求说明");
            }
            if (empty($ida['price'][0]) || empty($ida['price'][1])) {
                return ApiFormatResponse::error("第{$index}行子数据价格错误");
            }
            if ($ida['price'][0] && $ida['price'] && floatval($ida['price'][0]) > floatval($ida['price'][1])) {
                return ApiFormatResponse::error("第{$index}行子数据价格错误");
            }
            $ida['estimated_price_low'] = $ida['price'][0];
            $ida['estimated_price_high'] = $ida['price'][1];
            if (empty($ida['qty'])) {
                return ApiFormatResponse::error("第{$index}行子数据缺少数量");
            }
            if (empty($ida['target_date'])) {
                return ApiFormatResponse::error("第{$index}行子数据请选择需求完成日期");
            }
            $ida['target_date'] = date('Y-m-d H:i:s', $ida['target_date'] / 1000);
            if (empty($ida['estimated_description'])) {
                return ApiFormatResponse::error("第{$index}行子数据请填写估价说明");
            }
            if (empty($ida['target_description'])) {
                return ApiFormatResponse::error("第{$index}行子数据请填写需求完成目标");
            }
        }
        $validatorData['number'] = getNeddNumber($validatorData['need_type_id']);
        $validatorData['create_user_id'] = $user->id;

        try {
            DB::beginTransaction();
            $need = Need::create($validatorData);
            //为每个item_data 增加一个属性id =$need->id
            $item_data = array_map(function ($item) use ($need) {
                $item['need_id'] = $need->id;
                unset($item['price']);
                return $item;
            }, $item_data);
            foreach ($item_data as $item) {
                NeedItem::create($item);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getTraceAsString());
            return ApiFormatResponse::error($e->getMessage());
        }
        DB::commit();
        event(new NeedStatusChanged($need->id, $user->id, '创建'));
        return ApiFormatResponse::success('添加成功', ['data' => $need]);
    }

    /**
     * 更新需求
     */
    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $need = Need::findOrFail($id);

        $rules = [
            'name' => 'sometimes|required|string|max:255',
            'number' => 'sometimes|required|string|max:255|unique:need,number,' . $id,
            'need_type_id' => 'sometimes|required|integer',
            'need_channel_id' => 'sometimes|required|integer',
            'need_source_id' => 'sometimes|required|integer',
            'create_user_id' => 'sometimes|required|integer',
            'target_date' => 'sometimes|required|integer',
            'description' => 'sometimes|nullable|string',
            'item_data' => 'sometimes|array',
            'brand' => 'sometimes|required|string|max:255',
            'status' => 'sometimes|required|integer',
            // 添加其他字段的验证规则...
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }
        $validatorData = $validator->validated();
        //对校验的数据进行校验
        $item_data = $validatorData['item_data'];
        if (empty($item_data)) {
            return ApiFormatResponse::error('请选择需求子项数据');
        }
        foreach ($item_data as $index => &$ida) {
            $index++;
            if (empty($ida['content'])) {
                return ApiFormatResponse::error("第{$index}行子数据缺少需求说明");
            }
            if (empty($ida['price'][0]) || empty($ida['price'][1])) {
                return ApiFormatResponse::error("第{$index}行子数据价格错误");
            }
            if ($ida['price'][0] && $ida['price'] && floatval($ida['price'][0]) > floatval($ida['price'][1])) {
                return ApiFormatResponse::error("第{$index}行子数据价格大小错误");
            }
            $ida['estimated_price_low'] = $ida['price'][0];
            $ida['estimated_price_high'] = $ida['price'][1];
            if (empty($ida['qty'])) {
                return ApiFormatResponse::error("第{$index}行子数据缺少数量");
            }
            if (empty($ida['target_date'])) {
                return ApiFormatResponse::error("第{$index}行子数据请选择需求完成日期");
            }
            $ida['target_date'] = date('Y-m-d H:i:s', $ida['target_date'] / 1000);
            if (empty($ida['estimated_description'])) {
                return ApiFormatResponse::error("第{$index}行子数据请填写估价说明");
            }
            if (empty($ida['target_description'])) {
                return ApiFormatResponse::error("第{$index}行子数据请填写需求完成目标");
            }
        }
        $reCommit = false;//是否是退回的重新提交
        try {
            DB::beginTransaction();
            if ($validatorData['status'] == -1) {
                $reCommit = true;
                // 退回的重新提交
                $validatorData['status'] = 0;
            }
            $need->update($validatorData);
            //为每个item_data 增加一个属性id =$need->id
            $item_data = array_map(function ($item) use ($id) {
                $item['need_id'] = $id;
                unset($item['price']);
                return $item;
            }, $item_data);
            //移除原来的
            NeedItem::where('need_id', $id)->delete();
            foreach ($item_data as $item) {
                NeedItem::create($item);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getTraceAsString());
            return ApiFormatResponse::error($e->getMessage());
        }
        DB::commit();
        if ($reCommit) {
            event(new NeedStatusChanged($id, $user->id, '重新提交'));
        }
        return ApiFormatResponse::success('更新成功', ['data' => $need]);
    }

    /**
     * 删除需求
     */
    public function destroy($id)
    {
        $user = auth()->user();
        $need = Need::findOrFail($id);
        //只有status=0 或者status =-2 或者-1 才能删除  软删除 记录is_delete=1  delete_time 时间戳 而且只有创建人才能删除
        if ($need->status != 0 && $need->status != -2 && $need->status != -1) {
            return ApiFormatResponse::error('只有待确认、已终止、已驳回的需求才能删除');
        }
        if ($user->id != $need->create_user_id) {
            return ApiFormatResponse::error('只有创建人才能删除');
        }
        Need::where('id', $id)->update(
            [
                'is_delete' => 1,
                'delete_time' => time(),
            ]
        );
        return ApiFormatResponse::success('删除成功');
    }

    //需求有 确认  驳回  评审  3个方法 帮我写下  3个方法的逻辑
    public function confirm($id)
    {
        $user = auth()->user();
        $need = Need::with('needType')->findOrFail($id);

        $confirmUserIds = $need->needType->confirm_user_ids;
        if (!in_array($user->id, $confirmUserIds)) {
            return ApiFormatResponse::error('您没有确认的权限');
        }
        if ($need->status != 0) {
            return ApiFormatResponse::error('该需求状态不支持确认');
        }
        $need->update(['status' => 1, 'confirm_time' => time(), 'confirm_user_id' => $user->id]);

        event(new NeedStatusChanged($id, $user->id, '确认'));

        return ApiFormatResponse::success('确认成功');
    }

    //驳回 还有个参数reason 驳回原因
    public function reject(Request $request, $id)
    {
        $user = auth()->user();
        $need = Need::with('needType')->findOrFail($id);
        $confirmUserIds = $need->needType->confirm_user_ids;
        $reason = $request->input('reason');
        if (!in_array($user->id, $confirmUserIds)) {
            return ApiFormatResponse::error('您没有驳回的权限');
        }
        if ($need->status != 0) {
            return ApiFormatResponse::error('该需求状态不支持驳回');
        }
        $need->update(['status' => -1, 'reject_time' => time(), 'reject_user_id' => $user->id, 'reject_reason' => $reason]);

        event(new NeedStatusChanged($id, $user->id, '驳回'));

        return ApiFormatResponse::success('驳回成功');
    }


    public function review(Request $request, $id)
    {

        $user = auth()->user();
        $need = Need::with('needType')->findOrFail($id);
        $reviewUserIds = $need->needType->review_user_ids;
        if (!in_array($user->id, $reviewUserIds)) {
            return ApiFormatResponse::error('您没有评审的权限');
        }

        $reviewFileList = $request->input('fileList', []);
        $reviewContent = $request->input('review_content');
        $reviewStatus = $request->input('review_status');

        //取出$reviewFileList里的id组成$review_file_ids  用逗号分隔
        $reviewFileList = array_column($reviewFileList, 'id');
        $reviewFileIds = implode(',', $reviewFileList);
        if ($need->status != 1) {
            return ApiFormatResponse::error('该需求状态不支持评审');
        }
        if ($reviewStatus == 1) {
            //通过
            $need->update(['status' => 2, 'review_time' => time(), 'review_user_id' => $user->id, 'review_content' => $reviewContent, 'review_file_ids' => $reviewFileIds]);
            $message = '评审通过';
            event(new NeedStatusChanged($id, $user->id, $message));
        } else {
            //终止需求
            $need->update(['status' => -2, 'stop_time' => time(), 'stop_user_id' => $user->id, 'review_content' => $reviewContent, 'review_file_ids' => $reviewFileList]);
            $message = '终止';
            event(new NeedStatusChanged($id, $user->id, $message));
        }

        return ApiFormatResponse::success($message);

    }
}
