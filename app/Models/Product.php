<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products'; // 指定表名
    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
    protected $fillable = [
        'user_id',
        'category_id',
        'series_id',
        'image_id',
        'name',
        'code',
        'content',
        'order',
        'description',
        'is_public',
    ]; // 可


    public function getisPublicAttribute($value)
    {
        return $value == 1;
    }

    public function setisPublicAttribute($value)
    {
        $this->attributes['is_public'] = $value ? 1 : 0;
    }



    public function createUser()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function series()
    {
        return $this->belongsTo(ProductSeries::class,'series_id', 'id');
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class,'category_id', 'id');
    }

    //封面是image_id 和files表的id
    public function cover()
    {
        return $this->belongsTo(File::class, 'image_id', 'id');
    }
}
