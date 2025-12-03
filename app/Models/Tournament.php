<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Game;

class Tournament extends Model
{
    use HasFactory;

    /**
     * 表名
     *
     * @var string
     */
    protected $table = 'md_tournaments';

    /**
     * 可批量赋值的属性
     *
     * @var array
     */
    protected $fillable = [
        'tid',
        'name',
        'logo_url',
        'grade',
        'start_date',
        'end_date',
        'location',
        'prize_money',
    ];

    /**
     * 属性类型转换
     *
     * @var array
     */
    protected $casts = [
        'tid' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 获取Logo完整URL
     *
     * @param string|null $value
     * @return string|null
     */
    public function getLogoUrlAttribute(?string $value): ?string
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

    /**
     * 获取数据库中最大的tid
     *
     * @return int
     */
    public static function getMaxTid(): int
    {
        return self::max('tid') ?? 0;
    }

    /**
     * 根据tid查找赛事
     *
     * @param int $tid
     * @return Tournament|null
     */
    public static function findByTid(int $tid): ?Tournament
    {
        return self::where('tid', $tid)->first();
    }

    /**
     * 创建或更新赛事信息
     *
     * @param array $data
     * @return Tournament
     */
    public static function createOrUpdateByTid(array $data): Tournament
    {
        return self::updateOrCreate(
            ['tid' => $data['tid']],
            $data
        );
    }

    public function matches()
    {
        return $this->hasMany(Game::class);
    }
}
