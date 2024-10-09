<?php
// NeedLog.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NeedLog extends Model
{
    protected $fillable = ['need_id', 'user_id', 'status'];

    //增加和user得关联
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
