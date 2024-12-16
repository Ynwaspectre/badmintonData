<?php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectStage;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Services\OperationLogService;
use App\Models\OperationLog;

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

        $query->with([
            'leader' => function ($query) {
                $query->select('id', 'realname', 'avatar_url');
            },
            'creator' => function ($query) {
                $query->select('id', 'realname', 'avatar_url');
            },
            'stages'
        ]);

        $query->where('is_delete', 0);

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

        if ($request->filled('type')) {
            //0.全部 1.我负责的  2.我参与的
            if ($request->type == 1) {
                $query->where('leader_id', $user_id);
            }
            if ($request->type == 2) {
                $query->whereHas('stages', function ($query2) use ($user_id) {
                    $query2->where(function ($query3) use ($user_id) {
                        $query3->orWhere('leader_id', $user_id)
                            ->orWhereRaw('FIND_IN_SET(?, member_ids)', [$user_id]);
                    });
                });
            }
        }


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
            'description' => 'nullable|max:255',
            'leader_id' => 'required|exists:users,id',
            'is_public' => 'boolean',
            'range' => 'required|array',
        ];

        // 定义自定义验证错误消息
        $messages = [
            'name.required' => '名称是必填项。',
            'name.max' => '名称不能超过255个字符。',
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
            $projectMemberIds = [];
            $validatedData = $validator->validated();
            list($startDate, $endDate) = $validatedData['range'];
            $validatedData['code'] = Project::generateProjectCode();
            $validatedData['start_date'] = date('Y-m-d', $startDate / 1000);
            $validatedData['end_date'] = date('Y-m-d', $endDate / 1000);
            $projectMemberIds[] = $validatedData['leader_id'];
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
                $projectMemberIds = array_merge($projectMemberIds, $item['member_ids']);
                $projectMemberIds[] = $item['leader_id'];
                list($startDate, $endDate) = $item['range'];
                $projectStage->start_date = date('Y-m-d', $startDate / 1000);
                $projectStage->end_date = date('Y-m-d', $endDate / 1000);
                $projectStage->save();
            }
            //添加项目成员数据
            $projectMemberIds = array_unique($projectMemberIds);
            foreach ($projectMemberIds as $memberId) {
                $projectMember = new ProjectMember;
                $projectMember->project_id = $project->id;
                $projectMember->user_id = $memberId;
                $projectMember->save();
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
            $projectMemberIds = [];
            $validatedData = $validator->validated();
            list($startDate, $endDate) = $validatedData['range'];
            $validatedData['start_date'] = date('Y-m-d', $startDate / 1000);
            $validatedData['end_date'] = date('Y-m-d', $endDate / 1000);
            $projectMemberIds[] = $validatedData['leader_id'];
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
                $projectMemberIds = array_merge($projectMemberIds, $item['member_ids']);
                $projectMemberIds[] = $item['leader_id'];
            }
            //添加项目成员数据
            //先删除原来的项目成员数据
            ProjectMember::where('project_id', $project->id)->delete();
            $projectMemberIds = array_unique($projectMemberIds);
            foreach ($projectMemberIds as $memberId) {
                $projectMember = new ProjectMember;
                $projectMember->project_id = $project->id;
                $projectMember->user_id = $memberId;
                $projectMember->save();
            }
 
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }
  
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


    //获取项目的面板数据  项目的进度  项目的成员 项目的阶段
    public function getDashboardData($id)
    {
        $project = Project::with(['item_data', 'leader', 'creator'])->find($id);
        if (!$project) {
            return ApiFormatResponse::error('项目不存在');
        }
        $project->range = [
            strtotime($project->start_date) * 1000,
            strtotime($project->end_date) * 1000
        ];
        //对item_data处理
        $itemData = $project->item_data;
        function convertToTimestamp($date)
        {
            return strtotime($date) * 1000;
        }

        function parseMemberIds($memberIds)
        {
            return array_map('intval', explode(',', $memberIds));
        }

        foreach ($itemData as $key => $item) {
            $item->range = [
                convertToTimestamp($item->start_date),
                convertToTimestamp($item->end_date),
            ];
            $item->member_ids = parseMemberIds($item->member_ids);
        }


        $nodes = [];
        $edges = [];
        $currentId = '0';
        $x = 50;

        $nodes[] = [
            'id' => $currentId,
            'type' => 'start',
            'position' => ['x' => $x, 'y' => 90],
            'data' => ['label' => '开始'],
        ];

        //每2个一组
        $itemDataArr = array_chunk($itemData->toArray(), 2);
        foreach ($itemDataArr as $item) {
            $x += 360;
            //$item 可能只有一个
            //可能是两个  可能是一个   list($firstNode, $secondNode) = $item;这个如何优化
            $firstNode = isset($item[0]) ? $item[0] : null;
            $secondNode = isset($item[1]) ? $item[1] : null;

            if (!$firstNode) {
                continue;
            }

            $firstNodeId = strval($firstNode['id']);
            $nodes[] = [
                'id' => $firstNodeId,
                'type' => 'stage',
                'position' => ['x' => $x, 'y' => $secondNode ? 35 : 90],
                'data' => ['label' => $firstNode['name']],
            ];
            $edges[] = [
                'id' => 'e' . $currentId . '->' . $firstNodeId,
                'source' => $currentId,
                'target' => $firstNodeId,
                'animated' => true,
            ];
            $currentId = $firstNodeId;

            if ($secondNode) {
                $secondNodeId = strval($secondNode['id']);
                $nodes[] = [
                    'id' => $secondNodeId,
                    'type' => 'stage',
                    'position' => ['x' => $x, 'y' => 145],
                    'data' => ['label' => $secondNode['name']],
                ];
                $edges[] = [
                    'id' => 'e' . $firstNodeId . '->' . $secondNodeId,
                    'source' => $firstNodeId,
                    'target' => $secondNodeId,
                    'animated' => true,
                ];
                $currentId = $secondNodeId;
            }
        }

        $nodes[] = [
            'id' => $currentId . '1',
            'type' => 'end',
            'position' => ['x' => $x + 360, 'y' => 90],
            'data' => ['label' => '完成'],
        ];

        $edges[] = [
            'id' => 'e' . $currentId . '->' . ($currentId . '1'),
            'source' => $currentId,
            'target' => $currentId . '1',
            'animated' => true,
        ];

        // 合并节点和边的数组
        $nodes = array_merge($nodes);
        $edges = array_merge($edges);
        return ApiFormatResponse::success('获取成功', compact('project', 'nodes', 'edges'));

    }

  

    //获取项目成员
    public function getProjectMemberData($id)
    {
        $projectMembersData = ProjectMember::with([
            'user' => function ($query) {
                $query->select(['id', 'realname', 'avatar_url', 'work_code']);
            }
        ])->where('project_id', $id)->get();
        $projectData = Project::select(['id', 'name', 'status', 'leader_id'])->find($id);

        $projectTaskLeaderIds = Task::where('project_id', $id)->pluck('leader_id')->toArray();
        $projectTaskLeaderIds = array_unique($projectTaskLeaderIds);

        $projectTaskMemberIds = Task::where('project_id', $id)->pluck('member_ids')->toArray();
        //member_ids是逗号分割的
        $projectTaskMemberIds = array_map(function ($item) {
            return explode(',', $item);
        }, $projectTaskMemberIds);
        $projectTaskMemberIds = array_merge(...$projectTaskMemberIds);

        $stageLeaderIds = ProjectStage::where('project_id', $id)->pluck('leader_id')->toArray();

        foreach ($projectMembersData as $key => $item) {
            //职责分为阶段负责人  任务负责人  任务协助人
            $roles = [];
            if ($item->user_id == $projectData->leader_id) {
                $roles[] = '项目负责人';
            }
            if (in_array($item->user_id, $stageLeaderIds)) {
                $roles[] = '阶段负责人';
            }
            if (in_array($item->user_id, $projectTaskLeaderIds)) {
                $roles[] = '任务负责人';
            }
            if (in_array($item->user_id, $projectTaskMemberIds)) {
                $roles[] = '任务协助人';
            }
            $item->roles = implode(',', $roles);
        }

        return ApiFormatResponse::success('获取成功', compact('projectMembersData', 'projectData'));
    }

    //添加成员
    public function addMembers(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        //添加成员到project_members 已有的不添加  校验阶段状态 只有0和1 可以添加
        $member_ids = $request->input('member_ids');
        $stage_ids = $request->input('stage_ids');

        try {
            DB::beginTransaction();
            foreach ($member_ids as $member_id) {
                foreach ($stage_ids as $stage_id) {
                    //判断stage的状态
                    $stage = ProjectStage::find($stage_id);
                    if ($stage->status != 0 && $stage->status != 1) {
                        return ApiFormatResponse::error('阶段【' . $stage->name . '】的状态目前不能添加成员');
                    }
                    $projectMember = ProjectMember::where('project_id', $id)->where('user_id', $member_id)->first();
                    if ($projectMember) {
                        continue;
                    }
                    $projectMember = new ProjectMember;
                    $projectMember->project_id = $id;
                    $projectMember->user_id = $member_id;
                    $projectMember->save();

                    $projectStageMemberIds = ProjectStage::where('id', $stage_id)->pluck('member_ids')->toArray();
                    //获取projectStageMemberIds  去重
                    $projectStageMemberIds = array_unique(array_merge($projectStageMemberIds, $member_ids));
                    //更新project_stage的member_ids
                    ProjectStage::where('id', $stage_id)->update(['member_ids' => implode(',', $projectStageMemberIds)]);
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }
        return ApiFormatResponse::success('添加成功');
    }





    //启动项目
    public function startProject(Request $request, $id)
    {
        try {
            DB::beginTransaction();


            $project = Project::findOrFail($id);

            // Check if current user is project leader
            if ($project->leader_id != auth()->id()) {
                return ApiFormatResponse::error('只有项目负责人才能启动项目');
            }

            // Check if project exists and is not started
            if ($project->status != 0) {
                return ApiFormatResponse::error('项目已启动或已完成，无法重复启动');
            }

            // Update project status to started (1)
            $project->status = 1;
            $project->actual_start_time = now();
            $project->save();

            // 记录操作日志
            OperationLogService::record(
                OperationLog::MODULE_PROJECT,
                OperationLog::ACTION_START,
                $project->id,
                $project->name,
                [
                    'status' => $project->status,
                    'actual_start_time' => $project->actual_start_time
                ],
                '项目启动'
            );

            DB::commit();
            return ApiFormatResponse::success('项目启动成功，请阶段负责人启动第一个阶段');

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }
    }


    //获取项目里动态 从operation_logs 表里获取  
    public function getMoments(Request $request, $id)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        //根据$id 获取所有的任务id和阶段id
        $taskIds = Task::where('project_id', $id)->pluck('id')->toArray();
        $stageIds = ProjectStage::where('project_id', $id)->pluck('id')->toArray();
        


        $moments = OperationLog::with(['user' => function($query) {
                $query->select('id', 'realname', 'avatar_url');
            }])
            ->where(function($query) use ($id, $taskIds, $stageIds) {
                $query->where(function($q) use ($id) {
                    $q->where('module', OperationLog::MODULE_PROJECT)
                      ->where('target_id', $id);
                })
                ->orWhere(function($q) use ($taskIds) {
                    $q->where('module', OperationLog::MODULE_TASK)
                      ->whereIn('target_id', $taskIds);
                })
                ->orWhere(function($q) use ($stageIds) {
                    $q->where('module', OperationLog::MODULE_STAGE)
                      ->whereIn('target_id', $stageIds);
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate($pageSize, ['*'], 'page', $pageNo);

        $pageData = $moments->items();
        $total = $moments->total();

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }

}
