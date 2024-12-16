<?php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectStage;
use App\Models\Task;
use App\Models\User;
use App\Models\OperationLog;
use App\Services\OperationLogService;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TaskController extends Controller
{
    /**
     * 显示任务列表
     */
    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);
        $projectId = $request->input('project_id');

        $user = auth()->user();
        $user_id = $user->id;
        $query = Task::query();
        // 处理查询条件
        if ($projectId) {
            $query->where('project_id', $projectId);
        }
        $query->where('parent_id', 0);
        $query->with([
            'leader' => function ($query) {
                $query->select('id', 'realname', 'avatar_url');
            },
            'stage'
        ]);

        // 处理查询条件项目负责人可以看到所有任务  阶段负责人可以看到所有负责的阶段下面的任务    成员可以看到所有成员负责的任务
        $query->where(function ($query1) use ($user_id) {
            // 项目负责人
            $query1->orWhere(function ($query6) use ($user_id) {
                $query6->whereHas('project', function ($query7) use ($user_id) {
                    $query7->where('leader_id', $user_id);
                });
            });

            //阶段负责人
            $query1->orWhere(function ($query2) use ($user_id) {
                $query2->whereHas('stage', function ($query3) use ($user_id) {
                    $query3->where('leader_id', $user_id);
                });
            })
                //任务成员
                ->orWhere(function ($query4) use ($user_id) {
                    $query4->where(function ($query5) use ($user_id) {
                        $query5->orWhere('leader_id', $user_id)
                            ->orWhereRaw("FIND_IN_SET($user_id, member_ids)");
                        ;
                    });
                })
                //子任务成员
                ->orWhere(function ($query8) use ($user_id) {
                    $query8->whereHas('subTasks', function ($query9) use ($user_id) {
                        $query9->where('leader_id', $user_id)
                            ->orWhereRaw("FIND_IN_SET($user_id, member_ids)");
                    });
                });
        });

        if ($request->filled('code')) {
            //如何搜到子任务
            $query->where(function ($query) use ($request) {
                $query->where('code', 'like', "%{$request->code}%")
                    ->orWhereHas('subTasks', function ($query) use ($request) {
                        $query->where('code', 'like', "%{$request->code}%");
                    });
            });

        }
        if ($request->filled('name')) {
            //如何搜到子任务
            $query->where(function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->name}%")
                    ->orWhereHas('subTasks', function ($query) use ($request) {
                        $query->where('name', 'like', "%{$request->name}%");
                    });
            });
        }
        if ($request->filled('stage_id')) {
            $query->where('stage_id', $request->stage_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $list = $query->orderBy('created_at', 'desc')->paginate($pageSize, ['*'], 'page', $pageNo);
        // 遍历分页结果，添加 status_name 字段
        //创建个service 把这里面的封装下
        $pageData = $list->items();
        foreach ($pageData as $item) {
            //member_ids 转成数组
            //预估工时 number类型
            $item->estimated_hours = (float) $item->estimated_hours;
            $item->member_ids = array_map('intval', explode(',', $item->member_ids));
            $item->priority_name = Task::getPriorityMap()[$item->priority];
            $item->status_name = Task::getStatusMap()[$item->status];
            //获取子任务
            $subTasks = $item->subTasks()->with([
                'leader' => function ($query) {
                    $query->select('id', 'realname', 'avatar_url');
                },
                'stage'
            ])->where('parent_id', $item->id)->get();
            foreach ($subTasks as $subTask) {
                $subTask->priority_name = Task::getPriorityMap()[$subTask->priority];
                $subTask->status_name = Task::getStatusMap()[$subTask->status];
                $subTask->content = $subTask->content ?? '';
            }
            $item->children = $subTasks;
            $item->content = $item->content ?? '';
        }
        $total = $list->total();

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }


    /**
     * 存储新创建的任务
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        // 定义验证规则
        // image_id 在files表要存在  parent_id可以是0 或者是task表的id

        $rules = [
            'name' => 'required|max:255',
            'leader_id' => 'required|exists:users,id',
            'priority' => 'required|integer',
            'member_ids' => 'nullable|array',
            'member_ids.*' => 'exists:users,id',
            'project_id' => 'required|exists:projects,id',
            "parent_id" => "nullable",
            'stage_id' => 'required|exists:project_stages,id',
            'estimated_hours' => 'required|numeric',
            'content' => 'nullable|string',
        ];

        // 定义自定义验证错误消息
        $messages = [
            'name.required' => '名称是必填项。',
            'name.max' => '名称不能超过255个字符。',
            'leader_id.required' => '负责人是必填项。',
            'leader_id.exists' => '负责人不存在。',
            'priority.required' => '优先级是必填项。',
            'priority.integer' => '优先级必须是整数。',
            'member_ids.array' => '成员必须是数组。',
            'member_ids.*.exists' => '成员不存在。',
            'project_id.required' => '项目是必填项。',
            'project_id.exists' => '项目不存在。',
            'stage_id.required' => '阶段是必填项。',
            'stage_id.exists' => '阶段不存在。',
            'estimated_hours.required' => '预计工时是必填项。',
            'estimated_hours.numeric' => '预计工时必须是数字。',
            'content.string' => '内容必须是字符串。',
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
            $validatedData['code'] = Task::generateTaskCode();
            $validatedData['member_ids'] = implode(',', $validatedData['member_ids']);
            // 保存任务
            $task = Task::create($validatedData);

            TaskService::recordCreateLog($task);
            
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }
        return ApiFormatResponse::success('创建成功', compact('task'));
    }

    public function update(Request $request, $id)
    {
        $task = Task::find($id);
        if (!$task) {
            return ApiFormatResponse::error('任务不存在');
        }

        $user = auth()->user();

        // 检查用户是否是负责人或协作人
        $isLeader = $task->leader_id == $user->id;

        // 如果不是负责人，且更新的字段不仅仅是status，则无权限更新
        if (!$isLeader && (count($request->all()) > 2 || !isset($request->status))) {
            return ApiFormatResponse::error('无权限更新此任务');
        }

        try {
            DB::beginTransaction();

            // 负责人可以更新所有字段
            $rules = [
                'name' => 'sometimes|required|max:255',
                'leader_id' => 'sometimes|required|exists:users,id',
                'priority' => 'sometimes|required|integer',
                'member_ids' => 'sometimes|array',
                'member_ids.*' => 'exists:users,id',
                'project_id' => 'sometimes|required|exists:projects,id',
                'stage_id' => 'sometimes|required|exists:project_stages,id',
                'estimated_hours' => 'sometimes|required|numeric',
                'content' => 'nullable|string',
                'status' => 'sometimes|required|integer',
            ];

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return ApiFormatResponse::error($validator->errors()->all());
            }

            $validatedData = $validator->validated();

            if (isset($validatedData['member_ids'])) {
                $validatedData['member_ids'] = implode(',', $validatedData['member_ids']);
            }
            
            // 记录操作日志
            TaskService::recordUpdateLog($task, $validatedData);

            // 更新任务
            $task->update($validatedData);


            DB::commit();
            return ApiFormatResponse::success('更新成功', compact('task'));

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }
    }


    //获取优先级选项参数
    public function getPriorityOptions()
    {
        $priorityData = Task::getPriorityMap();
        //组成id和name的形式
        $priorityData = array_map(function ($value, $key) {
            return ['id' => $key, 'name' => $value];
        }, array_values($priorityData), array_keys($priorityData));
        return ApiFormatResponse::success('获取成功', compact('priorityData'));
    }

    public function getTaskBasicInfo($id)
    {
        $task = Task::with([
            'leader' => function ($query) {
                $query->select('id', 'realname', 'avatar_url');
            }
        ])->find($id);
        $task->priority_name = Task::getPriorityMap()[$task->priority];
        $task->status_name = Task::getStatusMap()[$task->status];
        $task->members = User::whereIn('id', explode(',', $task->member_ids))
            ->select('id', 'realname', 'avatar_url')
            ->get();
        //content为null 则显示空字符
        $task->content = $task->content ?? '';

        return ApiFormatResponse::success('获取成功', compact('task'));
    }



    public function logs($id)
    {
        $pageSize = request('pageSize', 10);
        $pageNo = request('pageNo', 1);
        
        $logs = OperationLog::with('operator')
            ->where('target_id', $id)
            ->where('module', OperationLog::MODULE_TASK)
            ->orderBy('created_at', 'desc')
            ->paginate($pageSize, ['*'], 'page', $pageNo);
        $pageData = $logs->items();
        $total = $logs->total();
        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }
}


