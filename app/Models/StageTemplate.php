<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StageTemplate extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'stage_template';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'description',
        'item_data',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'stage_data' => 'array', // 如果 stage_data 是 JSON 格式，可以这样转换
    ];

    /**
     * Get the leader associated with the stage template.
     */
    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id'); // 假设 User 是用户模型
    }

    public function getEnableAttribute($value)
    {
        return $value == 1;
    }

    public function setEnableAttribute($value)
    {
        $this->attributes['enable'] = $value ? 1 : 0;
    }

    public function getItemDataAttribute($value)
    {
        return json_decode($value,true);
    }



    /**
     * Get the members associated with the stage template.
     */
    public function members()
    {
        // 假设 member_ids 是逗号分隔的 ID 字符串
        // 这里需要自定义逻辑来解析这个字符串并返回对应的用户集合
        $memberIds = explode(',', $this->member_ids);
        return User::whereIn('id', $memberIds)->get(); // 假设 User 是用户模型
    }
}
