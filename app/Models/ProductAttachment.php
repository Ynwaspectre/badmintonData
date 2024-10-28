<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttachment extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_attachment';


    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'product_id',
        'attachment_id',
    ];



    // 你可以在这里添加其他模型方法，比如关系定义等
    //product_id和product 表
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    //image_id和files 表
    public function attachment()
    {
        return $this->belongsTo(File::class, 'attachment_id', 'id');
    }

}
