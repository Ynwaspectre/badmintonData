<?php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProjectStageController extends Controller
{

    //获取项目的阶段数据
    public function getStageList($id)
    {
        $stageData = ProjectStage::with(['leader', 'tasks'])->where('project_id', $id)->get();
        //对stageData处理
        foreach ($stageData as $key => $stage) {
            $stage->member_count = $stage->member_count;
        }
        return ApiFormatResponse::success('获取成功', compact('stageData'));
    }

    //获取项目的可选阶段
    public function getStageOptions(Request $request)
    {
        $project_id = $request->input('project_id');
        $status = $request->input('status');
        $stageData = ProjectStage::where('project_id', $project_id)
            ->select([
                'id',
                'name',
                'start_date',
                'end_date',
                'leader_id'
            ])
            ->where('status', $status)
            ->get()->toArray();
        //筛选出我作为leader_id的阶段
        return ApiFormatResponse::success('获取成功', compact('stageData'));
    }

    //获取该阶段下得父任务
    public function getStageParentTaskOptions($stage_id)
    {
        $taskData = Task::where('stage_id', $stage_id)
            ->select([
                'id',
                'name'
            ])
            ->where('parent_id', 0)
            ->get()->toArray();
        //如果$taskData是空  则加一个数据 id=0 name=无父任务
        array_unshift($taskData, [
            'id' => 0,
            'name' => '无父任务'
        ]);
        return ApiFormatResponse::success('获取成功', compact('taskData'));
    }


    //获取该阶段下的成员
    public function getStageUserOptions($stage_id)
    {
        $stage = ProjectStage::find($stage_id);
        $member_ids = explode(',', $stage->member_ids);
        $leader_id = $stage->leader_id;
        //选包含的
        $member_ids[] = $leader_id;
        $member_ids = array_unique($member_ids);
        $userData = User::whereIn('id', $member_ids)
            ->select([
                'id',
                'realname',
                'avatar_url',
                'work_code'
            ])
            ->get();
        return ApiFormatResponse::success('获取成功', compact('userData'));
    }



    // 获取阶段的基本信息
    public function getStageBasicInfo($id)
    {
        $stage = ProjectStage::with(['leader:id,realname,avatar_url,work_code', 'tasks'])->find($id);
        $stage->members = User::whereIn('id', explode(',', $stage->member_ids))
            ->select(['id', 'realname', 'avatar_url', 'work_code'])
            ->get();
        return ApiFormatResponse::success('获取成功', compact('stage'));
    }

    // 获取阶段的任务信息
    public function getStageTasks($id)
    {
        $tasks = Task::where('stage_id', $id)->get();
        //任务名称
        //任务描述
        //任务优先级
        //任务进度
        //任务状态
        //只需要上面5个字段
        $taskData = $tasks->map(function ($task) {
            return [
                'name' => $task->name,
                'description' => $task->description,
                'priority' => $task->priority,
                'progress' => 0,
                'status' => $task->status,
                'parent_id' => $task->parent_id,
                'id' => $task->id,
             
            ];
        }); 

      


        return ApiFormatResponse::success('获取成功', compact('taskData'));    
    }

    //获取阶段的统计信息
    public function getStageStatistics($id)
    {

        $stage = ProjectStage::with('tasks')->find($id);

        // Get tasks for this stage
        $tasks = $stage->tasks;
        //获取任务的难度分布
        $taskDifficultyOption = Task::getTaskDifficultyOption($tasks);
        $taskStatusOption=Task::getTaskStatusOption($tasks);
        $statisticsData = [
            'taskDifficultyOption' => $taskDifficultyOption,
            'taskStatusOption' => $taskStatusOption
        ];

        return ApiFormatResponse::success('获取成功', compact('statisticsData'));
    }



    // 启动阶段
    public function startStage($id)
    {
        try {
            $stage = ProjectStage::findOrFail($id);

            // Check if current user is stage leader
            if ($stage->leader_id != auth()->id()) {
                return ApiFormatResponse::error('只有阶段负责人才能启动阶段');
            }

            // Check if stage is not started
            if ($stage->status != 0) {
                return ApiFormatResponse::error('阶段已启动或已完成，无法重复启动');
            }
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ApiFormatResponse::error('阶段不存在');
        }

        $stage->status = 1;
        $stage->actual_start_time = time();
        $stage->save();
        return ApiFormatResponse::success('启动成功', compact('stage'));
    }
}
