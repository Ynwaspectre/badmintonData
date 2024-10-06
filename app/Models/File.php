<?php

// app/Models/File.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class File extends Model
{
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
}
