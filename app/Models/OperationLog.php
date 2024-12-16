<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperationLog extends Model
{
    protected $fillable = [
        'module',
        'action',
        'operator_id',
        'target_id',
        'target_name',
        'content',
        'original_data',
        'new_data',
        'params',
        'remark',
        'changed_fields'
    ];

    protected $casts = [
        'params' => 'array',
        'changed_fields' => 'array'
    ];

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    // 定义模块常量
    const MODULE_PROJECT = 'project';
    const MODULE_TASK = 'task';
    const MODULE_STAGE = 'stage';

    // 定义操作常量
    const ACTION_CREATE = 'create';
    const ACTION_UPDATE = 'update';
    const ACTION_DELETE = 'delete';
    const ACTION_START = 'start';
    const ACTION_COMPLETE = 'complete';

    // 获取所有模块
    public static function getModules()
    {
        return [
            self::MODULE_PROJECT => '项目',
            self::MODULE_TASK => '任务',
            self::MODULE_STAGE => '阶段'
        ];
    }

    // 获取所有操作
    public static function getActions()
    {
        return [
            self::ACTION_CREATE => '创建',
            self::ACTION_UPDATE => '更新',
            self::ACTION_DELETE => '删除',
            self::ACTION_START => '启动',
            self::ACTION_COMPLETE => '完成'
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}