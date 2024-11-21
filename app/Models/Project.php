<?php

namespace App\Models;




use Illuminate\Database\Eloquent\Model;

class Project extends  Model
{
    protected $table = 'projects'; // 指定表名
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'code',
        'leader_id',
        'description',
        'start_date',
        'end_date',
        'creator_id',
        'is_public'
    ];


    protected static function getStatusNames()
    {
        return [
            0 => '未开始',
            1 => '进行中',
            2 => '已完成',
        ];
    }

    public function getStatusNameAttribute()
    {
        return static::getStatusNames()[$this->status] ?? '未知状态';
    }


    public function getisPublicAttribute($value)
    {
        return $value == 1;
    }

    public function setisPublicAttribute($value)
    {
        $this->attributes['is_public'] = $value ? 1 : 0;
    }

    //有多个stage
    public function stages(){
        return $this->hasMany(ProjectStage::class);
    }
    public function item_data(){
        return $this->hasMany(ProjectStage::class);
    }

    //负责人
    public function leader(){
        return $this->belongsTo(User::class);
    }

    public function creator(){
        return $this->belongsTo(User::class);
    }
}
