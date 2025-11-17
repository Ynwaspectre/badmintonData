<?php

// app/Models/File.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class File extends Model
{
    protected $table = 'sys_files';
    protected $fillable = [
        'user_id',
        'original_name',
        'stored_name',
        'file_path',
        'mime_type',
        'extension',
        'size',
        'upload_time',
        'status',
        'is_image',
    ];


    public function upload_user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getSizeAttribute($value): string
    {
        return formatBytes($value);
    }
}
