<?php

// app/Models/NeedItem.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NeedItem extends Model
{
    protected $table = 'need_item';

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
    protected $fillable = [
        'need_id',
        'estimated_price_low',
        'estimated_price_high',
        'estimated_description',
        'qty',
        'content',
        'target_date',
        'target_description',
        'file_ids',
        'remark',
    ];

    // 定义与 Need 的关联
    public function need()
    {
        return $this->belongsTo(Need::class, 'need_id');
    }
}
