<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductSpecRel extends Model
{
    use HasFactory;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_spec_rel';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'product_id',
        'spec_id',
        'spec_value_id',
    ];

    // 如果需要，可以添加其他模型方法，比如关系定义等
    public function spec_value(){
        return $this->belongsTo(SpecValue::class,'spec_value_id','id');
    }
    public function spec(){
        return $this->belongsTo(Spec::class,'spec_id','id');
    }
}
