<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpiderLog extends Model
{
    use HasFactory;

    protected $table = 'sys_spider_logs';

    protected $fillable = [
        'spider_type',
        'target_url',
        'error_type',
        'related_id',
        'message',
        'payload',
        'is_resolved',
    ];

    protected $casts = [
        'payload' => 'array',
        'is_resolved' => 'boolean',
    ];
}

