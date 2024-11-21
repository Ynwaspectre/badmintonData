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
        'status'
    ];


    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id'); // 假设 User 是用户模型
    }
}
