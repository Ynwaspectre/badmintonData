<?php

namespace App\Models;




use Illuminate\Database\Eloquent\Model;

class ProjectStage extends  Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'project_id',
        'leader_id',
        'member_ids',
        'start_date',
        'end_date',
        'actual_start_time',
        'actual_end_time',
        'status'
    ];


    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id'); // 假设 User 是用户模型
    }



    public function project(){
        return $this->belongsTo(Project::class,'project_id');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class,'stage_id');
    }

    public function getMemberCountAttribute()
    {
        $memberIds = explode(',', $this->member_ids);
        $leaderId = $this->leader_id;
        return count(array_unique(array_merge($memberIds,[$leaderId])));
    }
}
