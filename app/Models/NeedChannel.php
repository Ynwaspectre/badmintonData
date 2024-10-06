<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NeedChannel extends Model
{
    use HasFactory;

    protected $table = 'need_channel';

    protected $fillable = [
        'need_type_id',
        'code',
        'name',
        'description',
        'enable',
    ];

// 如果需要的话，可以添加与需求类型的关系
    public function needType()
    {
        return $this->belongsTo(NeedType::class, 'need_type_id');
    }

    public function getEnableAttribute($value)
    {
        return $value == 1;
    }

    public function setEnableAttribute($value)
    {
        $this->attributes['enable'] = $value ? 1 : 0;
    }

}
