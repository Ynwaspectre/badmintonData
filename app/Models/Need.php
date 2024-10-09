<?php
// app/Models/Need.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class Need extends Model
{
    use HasFactory;

    protected $table = 'need';
    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
    protected $fillable = [
        'name',
        'number',
        'need_type_id',
        'need_channel_id',
        'need_source_id',
        'create_user_id',
        'target_date',
        'brand',
        'status',
        'description',
        'created_at',
        'confirm_time',
        'confirm_user_id',
        'reject_time',
        'reject_reason',
        'reject_user_id',
        'stop_time',
        'stop_user_id',
        'review_user_id',
        'review_file_ids',
        'review_content',
        'review_time',
        'delete_time',
        'is_delete',
        'updated_at',
    ];

    // 定义与需求类型的关系
    public function needType()
    {
        return $this->belongsTo(NeedType::class, 'need_type_id');
    }

    // 定义与需求渠道的关系
    public function needChannel()
    {
        return $this->belongsTo(NeedChannel::class, 'need_channel_id');
    }

    // 定义与需求来源的关系
    public function needSource()
    {
        return $this->belongsTo(NeedSource::class, 'need_source_id');
    }

    // 定义创建人的关系
    public function createUser()
    {
        return $this->belongsTo(User::class, 'create_user_id');
    }

    // 定义确认人的关系
    public function confirmUser()
    {
        return $this->belongsTo(User::class, 'confirm_user_id');
    }

    // 定义退回人的关系
    public function rejectUser()
    {
        return $this->belongsTo(User::class, 'reject_user_id');
    }

    // 定义终止人的关系
    public function stopUser()
    {
        return $this->belongsTo(User::class, 'stop_user_id');
    }

    // 定义审批人的关系
    public function reviewUser()
    {
        return $this->belongsTo(User::class, 'review_user_id');
    }


    public function getStatusNameAttribute()
    {
        switch ($this->status) {
            case 0:
                return '待确认';
            case 1:
                return '待评审';
            case 2:
                return '评审完成';
            case -1:
                return '已退回';
            case -2:
                return '已终止';
            default:
                return '未知状态';
        }
    }


    public function getTargetDateAttribute($value)
    {
        return strtotime($value)*1000;//转换成毫秒
    }

    public function setTargetDateAttribute($value)
    {
        $this->attributes['target_date'] = date('Y-m-d H:i:s',$value/1000);
    }


    public function item_data()
    {
        return $this->hasMany(NeedItem::class, 'need_id');
    }

    // Need 模型
    public function needLogs()
    {
        return $this->hasMany(NeedLog::class, 'need_id');
    }
}
