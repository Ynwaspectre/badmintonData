<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NeedType extends Model
{
    use HasFactory;

    protected $table = 'need_type';

    protected $fillable = ['name', 'code', 'description', 'confirm_user_ids', 'review_user_ids', 'enable', 'template_data'];



    public function getEnableAttribute($value)
    {
        return $value == 1;
    }

    public function setEnableAttribute($value)
    {
        $this->attributes['enable'] = $value ? 1 : 0;
    }


    public function getTemplateDataAttribute($value)
    {
        $value = json_decode($value, true);
        return empty($value) ? [] : $value;
    }


    public function setTemplateDataAttribute($value)
    {
        $this->attributes['template_data'] = json_encode($value);
    }


    public function setConfirmUserIdsAttribute($value)
    {
        $this->attributes['confirm_user_ids'] = $value ? implode(',', $value) : '';
    }

    public function getConfirmUserIdsAttribute($value)
    {
        if (empty($value)) {
            return [];
        }
        $valueArr = explode(',', $value);
        $valueArr = array_map(function ($item) {
            return intval($item);
        }, $valueArr);

        return $valueArr;
    }


    public function setReviewUserIdsAttribute($value)
    {
        $this->attributes['review_user_ids'] = $value ? implode(',', $value) : '';
    }

    public function getReviewUserIdsAttribute($value)
    {
        if (empty($value)) {
            return [];
        }
        $valueArr = explode(',', $value);
        $valueArr = array_map(function ($item) {
            return intval($item);
        }, $valueArr);

        return $valueArr;
    }

}
