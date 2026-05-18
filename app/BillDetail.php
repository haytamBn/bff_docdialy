<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class BillDetail
 * @package App
 * @OA\Schema(
 *     schema="BillDetailRequest",
 *     type="object",
 *     title="Bill Detail Request",
 *     required={"category","product_id","price"},
 *     properties={
 *         @OA\Property(property="category", type="string", enum={"appointment_type","allowance"}),
 *         @OA\Property(property="product_id", type="integer"),
 *         @OA\Property(property="bill_id", type="integer"),
 *         @OA\Property(property="price", type="float"),
 *         @OA\Property(property="quantity", type="float"),
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="duration", type="integer"),
 *         @OA\Property(property="color", type="string"),
 *         @OA\Property(property="medical_benefit_name", type="string"),
 *         @OA\Property(property="discount", type="float")
 *     }
 * )
 */
class BillDetail extends Model
{

    protected $fillable=[
         'category','product_id','bill_id','price',
         'medical_benefit_name', 'discount', 'name', 'color', 'duration','quantity',
        'isRemote', 'isControle', 'prepaid', 'isModifiable', 'isActive', 'isDefault', 'bookOnline',
        'isAtHome'
    ];

    public function bill(){
        return $this->belongsTo('App\Bill');
    }

    public function product(){
        return $this->belongsTo(Allowance::class);
    }
}
