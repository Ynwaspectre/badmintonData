<?php

namespace App\Services;

use App\Models\OperationLog;

class OperationLogService
{
    public static function record($module, $action, $targetId, $targetName, $content = '', $originalData = '', $newData = '', $changedFields = [], $params = [])
    {
        return OperationLog::create([
            'module' => $module,
            'action' => $action,
            'operator_id' => auth()->id(),
            'target_id' => $targetId,
            'target_name' => $targetName,
            'original_data' => $originalData,
            'new_data' => $newData,
            'content' => $content,
            'params' => $params,
            'changed_fields' => $changedFields,
        ]);
    }
    

} 