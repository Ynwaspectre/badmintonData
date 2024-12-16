<?php

namespace App\Services;

use App\Models\Task;
use App\Models\OperationLog;
use App\Models\User;

class TaskService
{

    /**
     * 记录任务创建日志
     * 
     * @param Task $task 任务模型
     * @return void
     */
    public static function recordCreateLog(Task $task)
    {
        $content = "创建了任务 {$task->name}";
        
        OperationLogService::record(
            OperationLog::MODULE_TASK,
            OperationLog::ACTION_CREATE,
            $task->id,
            $task->name,
            $content,
            '',
            json_encode($task->toArray()),
            []
        );
    }

    /**
     * 记录任务删除日志
     * 
     * @param Task $task 任务模型
     * @return void
     */
    public static function recordDeleteLog(Task $task)
    {
        $content = "删除了任务 {$task->name}";

        OperationLogService::record(
            OperationLog::MODULE_TASK, 
            OperationLog::ACTION_DELETE,
            $task->id,
            $task->name,
            $content,
            json_encode($task->toArray()),
            '',
            []
        );
    }



    
    /**
     * 记录任务更新日志
     * 
     * @param Task $task 任务模型
     * @param array $validatedData 更新的数据
     * @return void
     */
    public static function recordUpdateLog(Task $task, array $validatedData)
    {
        $changedFields = [];
        $originalData = [];
        $newData = [];
        
        foreach ($validatedData as $field => $value) {
            if ($task->getOriginal($field) != $value) {
                $changedFields[] = $field;
                $originalData[$field] = $task->getOriginal($field);
                $newData[$field] = $value;
            }
        }

        if (!empty($changedFields)) {
            $fieldNames = Task::getFieldNames();
            foreach ($changedFields as $field) {
                if (isset($fieldNames[$field])) {
                    $content = self::generateFieldContent($field, $fieldNames[$field], $originalData[$field], $newData[$field]);
                    
                    OperationLogService::record(
                        OperationLog::MODULE_TASK,
                        OperationLog::ACTION_UPDATE,
                        $task->id,
                        $task->name,
                        $content,
                        json_encode([$field => $originalData[$field]]),
                        json_encode([$field => $newData[$field]]),
                        [$field]
                    );
                }
            }
        }
    }

    /**
     * 生成字段变更内容
     */
    private static function generateFieldContent($field, $fieldName, $originalValue, $newValue)
    {
        switch ($field) {
            case 'leader_id':
                $oldLeader = User::find($originalValue);
                $newLeader = User::find($newValue);
                return '更新了' . $fieldName . ' 从 ' . ($oldLeader ? $oldLeader->realname : '') . ' 改为 ' . ($newLeader ? $newLeader->realname : '');

            case 'member_ids':
                $oldMemberIds = array_filter(explode(',', $originalValue));
                $newMemberIds = array_filter(explode(',', $newValue));
                
                $changes = [];
                $addedMembers = array_diff($newMemberIds, $oldMemberIds);
                $removedMembers = array_diff($oldMemberIds, $newMemberIds);
                
                if (!empty($addedMembers)) {
                    $addedUsers = User::whereIn('id', $addedMembers)->pluck('realname')->toArray();
                    $changes[] = '新增成员: ' . implode(',', $addedUsers);
                }
                if (!empty($removedMembers)) {
                    $removedUsers = User::whereIn('id', $removedMembers)->pluck('realname')->toArray();
                    $changes[] = '移除成员: ' . implode(',', $removedUsers);
                }
                
                return '更新了' . $fieldName . ': ' . implode('; ', $changes);

            case 'estimated_hours':
                return '更新了' . $fieldName . ' 从 ' . $originalValue . 'h 改为 ' . $newValue . 'h';

            case 'priority':
                $priorityMap = Task::getPriorityMap();
                return '更新了' . $fieldName . ' 从 ' . $priorityMap[$originalValue] . ' 改为 ' . $priorityMap[$newValue];

            case 'content':
                return '更新了' . $fieldName;

            case 'status':
                $statusMap = Task::getStatusMap();
                return '更新了' . $fieldName . ' 从 ' . $statusMap[$originalValue] . ' 改为 ' . $statusMap[$newValue];

                
            default:
                return '更新了' . $fieldName . ' 从' . $originalValue . ' 改为 ' . $newValue;
        }
    }
}