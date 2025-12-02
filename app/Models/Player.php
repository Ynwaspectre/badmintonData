<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Player extends Model
{
    use HasFactory;

    /**
     * 表名
     *
     * @var string
     */
    protected $table = 'md_players';

    /**
     * 主键
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * 可批量赋值的属性
     *
     * @var array
     */
    protected $fillable = [
        'bwf_id',
        'sid',
        'name_en',
        'name_cn',
        'gender',
        'date_of_birth',
        'country_code',
        'handedness',
        'height_cm',
        'playing_style',
        'avatar_url',
    ];

    /**
     * 属性类型转换
     *
     * @var array
     */
    protected $casts = [
        'bwf_id' => 'integer',
        'sid' => 'integer',
        'height_cm' => 'integer',
        'date_of_birth' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 性别常量
     */
    const GENDER_MALE = 'M';
    const GENDER_FEMALE = 'F';

    /**
     * 惯用手常量
     */
    const HANDEDNESS_LEFT = 'LEFT';
    const HANDEDNESS_RIGHT = 'RIGHT';

    /**
     * 获取数据库中最大的sid
     *
     * @return int
     */
    public static function getMaxSid(): int
    {
        return self::max('sid') ?? 0;
    }

    /**
     * 根据sid查找球员
     *
     * @param int $sid
     * @return Player|null
     */
    public static function findBySid(int $sid): ?Player
    {
        return self::where('sid', $sid)->first();
    }

    /**
     * 创建或更新球员信息
     *
     * @param array $data
     * @return Player
     */
    public static function createOrUpdateBySid(array $data): Player
    {
        return self::updateOrCreate(
            ['sid' => $data['sid']],
            $data
        );
    }

    /**
     * 获取性别显示文本
     *
     * @return string
     */
    public function getGenderTextAttribute(): string
    {
        return $this->gender === self::GENDER_MALE ? '男' : '女';
    }

    /**
     * 获取惯用手显示文本
     *
     * @return string
     */
    public function getHandednessTextAttribute(): string
    {
        return $this->handedness === self::HANDEDNESS_LEFT ? '左手' : '右手';
    }

    /**
     * 获取年龄
     *
     * @return int|null
     */
    public function getAgeAttribute(): ?int
    {
        if (!$this->date_of_birth) {
            return null;
        }
        return $this->date_of_birth->age;
    }

    /**
     * 获取显示名称（优先中文）
     *
     * @return string
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->name_cn ?: $this->name_en;
    }

    /**
     * 获取头像完整URL
     * 
     * @param string|null $value
     * @return string|null
     */
    public function getAvatarUrlAttribute(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        // 如果是远程URL (http开头)，直接返回
        if (str_starts_with($value, 'http')) {
            return $value;
        }

        // 如果是本地路径，返回完整URL
        return asset($value);
    }
}

