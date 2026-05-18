<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class InvoiceLine
 * @package App
 * @OA\Schema(
 *     schema="InvoiceLineRequest",
 *     type="object",
 *     title="Invoice Line Request",
 *     required={"category","product_id","price"},
 *     properties={
 *         @OA\Property(property="category", type="string", enum={"pack","offer"}),
 *         @OA\Property(property="duration", type="integer"),
 *         @OA\Property(property="product_id", type="integer"),
 *         @OA\Property(property="invoice_id", type="string"),
 *         @OA\Property(property="price", type="float")
 *     }
 * )
 */
class InvoiceLine extends Model
{
    use SoftDeletes;
    protected $connection;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV')=='testing' ? 'sqlite' : 'pgsql';
    }


    protected $fillable=[
         'category','duration','product_id','invoice_id','price'
    ];



    public function invoice(){
        if($this->invoice_id) return $this->belongsTo('App\Models\Central\Invoice');
        return null;
    }
}
