<?php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;

use App\Models\Project;
use App\Models\ProjectStage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProjectController extends Controller
{
    /**
     * 显示项目列表
     */
    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        $user = auth()->user();
        $user_id = $user->id;
        $query = Project::query();

        $query->with(['leader' => function ($query) {
            $query->select('id', 'realname', 'avatar_url');
        }, 'creator' => function ($query) {
            $query->select('id', 'realname', 'avatar_url');
        }, 'stages']);


        // 处理查询条件 私有项目 应该是只有项目成员能看    公共项目 所有人都能看
        $query->where(function ($query1) use ($user_id) {
            $query1->orWhere(function ($query2) use ($user_id) {
                $query2->where('is_public', 0)
                    ->where(function ($query3) use ($user_id) {
                        $query3->orWhere('creator_id', $user_id)
                            ->orWhere('leader_id', $user_id)
                            ->orWhereHas('stages', function ($query4) use ($user_id) {
                                $query4->where(function ($query5) use ($user_id) {
                                    $query5->orWhere('leader_id', $user_id)
                                        ->orWhereRaw('FIND_IN_SET(?, member_ids)', [$user_id]);
                                });
                            });
                    });
            })
                ->orWhere(function ($query2) {
                    $query2->where('is_public', 1);
                });
        });


        if ($request->filled('code')) {
            $query->where('code', 'like', "{$request->code}%");
        }
        if ($request->filled('name')) {
            $query->where('name', 'like', "{$request->name}%");
        }

        $list = $query->orderBy('created_at', 'desc')->paginate($pageSize, ['*'], 'page', $pageNo);
        // 遍历分页结果，添加 status_name 字段
        //创建个service 把这里面的封装下
        $pageData = $list->items();
        foreach ($pageData as $p) {
            $p->status_name = $p->status_name;
        }
        $total = $list->total();

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }


    /**
     * 存储新创建的项目
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        // 定义验证规则
        // image_id 在files表要存在
        $rules = [
            'name' => 'required|max:255',
            'code' => 'required|unique:projects|max:20',
            'description' => 'nullable|max:255',
            'leader_id' => 'required|exists:users,id',
            'is_public' => 'boolean',
            'range' => 'required|array',
        ];

        // 定义自定义验证错误消息
        $messages = [
            'name.required' => '名称是必填项。',
            'name.max' => '名称不能超过255个字符。',
            'code.required' => '项目编码是必填项。',
            'code.unique' => '项目编码已存在，请使用其他代码。',
            'is_public.boolean' => '公开状态必须是布尔值。',
            'range.required' => '周期范围是必填项。',
            'range.array' => '周期范围必须是数组。',
            'leader_id.required' => '负责人是必填项。',
            'leader_id.exists' => '负责人不存在。',
            'description.max' => '描述不能超过255个字符。',
        ];

        // 执行验证，并传入自定义错误消息
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        //下面代码加到事务里
        try {
            DB::beginTransaction();
            $validatedData = $validator->validated();
            list($startDate, $endDate) = $validatedData['range'];
            $validatedData['start_date'] = date('Y-m-d', $startDate / 1000);
            $validatedData['end_date'] = date('Y-m-d', $endDate / 1000);
            $validatedData['creator_id'] = $user->id;
            $project = Project::create($validatedData);

            //添加阶段数据
            $itemData = $request->input('item_data', []);
            if (empty($itemData)) {
                return ApiFormatResponse::error('请添加阶段数据');
            }
            foreach ($itemData as $item) {
                $projectStage = new ProjectStage;
                $projectStage->project_id = $project->id;
                $projectStage->name = $item['name'];
                $projectStage->leader_id = $item['leader_id'];
                $projectStage->member_ids = implode(',', $item['member_ids']);
                list($startDate, $endDate) = $item['range'];
                $projectStage->start_date = date('Y-m-d', $startDate / 1000);
                $projectStage->end_date = date('Y-m-d', $endDate / 1000);
                $projectStage->save();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }
        return ApiFormatResponse::success('创建成功', compact('project'));
    }


    //更新项目
    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $project = Project::find($id);
        if (!$project) {
            return ApiFormatResponse::error('项目不存在');
        }
        //只有负责人可以编辑
        if ($project->leader_id != $user->id) {
            return ApiFormatResponse::error('您没有权限编辑该项目');
        }
        //只有状态是0 未开始的可以编辑
        if ($project->status != 0) {
            return ApiFormatResponse::error('项目状态已开始，无法编辑');
        }

        // 定义验证规则
        // image_id 在files表要存在
        $rules = [
            'name' => 'required|max:255',
            'code' => 'required|unique:projects,code,' . $id . '|max:20',
            'description' => 'nullable|max:255',
            'leader_id' => 'required|exists:users,id',
            'is_public' => 'boolean',
            'range' => 'required|array',
        ];
        // 定义自定义验证错误消息
        $messages = [
            'name.required' => '名称是必填项。',
            'name.max' => '名称不能超过255个字符。',
            'code.required' => '项目编码是必填项。',
            'code.unique' => '项目编码已存在，请使用其他代码。',
            'is_public.boolean' => '公开状态必须是布尔值。',
            'range.required' => '周期范围是必填项。',
            'range.array' => '周期范围必须是数组。',
            'leader_id.required' => '负责人是必填项。',
            'leader_id.exists' => '负责人不存在。'
        ];
        // 执行验证，并传入自定义错误消息
        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }
        //下面代码加到事务里
        try {
            DB::beginTransaction();
            $validatedData = $validator->validated();
            list($startDate, $endDate) = $validatedData['range'];
            $validatedData['start_date'] = date('Y-m-d', $startDate / 1000);
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }
        $project->update($validatedData);
        //添加阶段数据
        $itemData = $request->input('item_data', []);
        if (empty($itemData)) {
            return ApiFormatResponse::error('请添加阶段数据');
        }

        foreach ($itemData as $item) {
            //item里有id的进行更新  没有id的进行新增
            if (isset($item['id'])) {
                $projectStage = ProjectStage::find($item['id']);
                $projectStage->name = $item['name'];
                $projectStage->leader_id = $item['leader_id'];
                $projectStage->member_ids = implode(',', $item['member_ids']);
                list($startDate, $endDate) = $item['range'];
                $projectStage->start_date = date('Y-m-d', $startDate / 1000);
                $projectStage->end_date = date('Y-m-d', $endDate / 1000);
                $projectStage->save();
            } else {
                $projectStage = new ProjectStage;
                $projectStage->project_id = $project->id;
                $projectStage->name = $item['name'];
                $projectStage->leader_id = $item['leader_id'];
                $projectStage->member_ids = implode(',', $item['member_ids']);
                list($startDate, $endDate) = $item['range'];
                $projectStage->start_date = date('Y-m-d', $startDate / 1000);
                $projectStage->end_date = date('Y-m-d', $endDate / 1000);
                $projectStage->save();
            }
        }
        DB::commit();
        return ApiFormatResponse::success('更新成功', compact('project'));
    }

    //获取项目详情
    public function getProjectDetail($id)
    {
        $project = Project::with(['item_data'])->find($id);
        $project->range = [
            strtotime($project->start_date) * 1000,
            strtotime($project->end_date) * 1000
        ];
        //对item_data处理
        $itemData = $project->item_data;
        foreach ($itemData as $item) {
            $item->range = [
                strtotime($item->start_date) * 1000,
                strtotime($item->end_date) * 1000
            ];
            //intval
            $item->member_ids = array_map(function ($id) {
                return intval($id);
            }, explode(',', $item->member_ids));
        }
        return ApiFormatResponse::success('获取成功', compact('project'));

    }
}
