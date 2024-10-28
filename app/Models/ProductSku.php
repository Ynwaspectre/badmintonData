<?php
// NeedLog.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductSku extends Model
{

    protected $table = 'product_sku';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'product_spec_rel_ids',
        'product_id',
        'material_code'
    ];
}
