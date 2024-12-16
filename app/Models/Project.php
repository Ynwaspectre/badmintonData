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
        'is_public',
        'actual_start_time'
    ];


    protected static function getStatusMap()
    {
        return [
            0 => '未开始',
            1 => '进行中',
            2 => '已完成',
        ];
    }

    /**
     * 生成项目编号
     *
     * @return string
     */
    public static function generateProjectCode()
    {
        // 以 'P' 开头，后跟当前日期（格式为 YYYYMM）
        $code = 'P' . date('Ym');

        // 检查编号是否已存在，并添加一个随机数以确保唯一性
        $randomNumber = rand(1000, 9999);
        $uniqueCode = $code . $randomNumber;

        // 检查数据库中是否已存在该编号
        while (self::where('code', $uniqueCode)->exists()) {
            // 如果存在，增加随机数并重新生成
            $randomNumber = rand(1000, 9999);
            $uniqueCode = $code . $randomNumber;
        }

        return $uniqueCode;
    }

    public function getStatusNameAttribute()
    {
        return static::getStatusMap()[$this->status] ?? '未知状态';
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
