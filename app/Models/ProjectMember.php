<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectMember extends Model
{
    use HasFactory;

    protected $table = 'project_members'; // 如果表名不是模型名的复数形式，则需要指定

    protected $primaryKey = 'project_id'; // 主键设置为 project_id

    public $incrementing = false; // 指定主键是否自增，这里假设 project_id 不是自增的

    protected $fillable = [
        'project_id', 'user_id', 'created_at', 'updated_at'
    ];

    // 如果需要，可以添加其他模型属性和方法

    // 定义关联关系
    public function project(){
        return $this->belongsTo(Project::class, 'project_id');
    }
    public function user(){
        return $this->belongsTo(User::class, 'user_id');
    }
}
