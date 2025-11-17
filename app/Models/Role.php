<?php

namespace App\Models;




use Illuminate\Database\Eloquent\Model;

class Role extends  Model
{
    protected $table = 'sys_roles';
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'code'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [

    ];


    public function getEnableAttribute($value)
    {
        return $value == 1;
    }

    public function setEnableAttribute($value)
    {
        $this->attributes['enable'] = $value ? 1 : 0;
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'sys_permission_role', 'role_id', 'permission_id');
    }
}
