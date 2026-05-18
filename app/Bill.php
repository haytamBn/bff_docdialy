<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class Bill
 * @package App
 * @OA\Schema(
 *     schema="BillRequest",
 *     type="object",
 *     title="Bill Request",
 *     required={"consultation_id"},
 *     properties={
 *         @OA\Property(property="reference", type="string"),
 *         @OA\Property(property="status", type="string", enum={"pending","canceled","paid"}),
 *         @OA\Property(property="payment_method", type="string", enum={"bank_check","bank_transfer","cash_payment","bank_card"}),
 *         @OA\Property(property="payment_reference", type="string"),
 *         @OA\Property(property="draft_mode", type="boolean"),
 *         @OA\Property(property="consultation_id", type="integer"),
 *         @OA\Property(property="appointment_id", type="integer"),
 *         @OA\Property(property="total", type="number")
 *     }
 * )
 * @OA\Schema(
 *     schema="BillStoreRequest",
 *     type="object",
 *     title="Bill Store Request",
 *     required={"consultation_id"},
 *     properties={
 *         @OA\Property(property="appointment_id", type="integer"),
 *         @OA\Property(property="consultation_id", type="integer"),
 *         @OA\Property(
 *             property="consultation",
 *             type="object",
 *             required={"id"},
 *             properties={
 *                 @OA\Property(property="id", type="integer"),
 *                 @OA\Property(property="appointment_type_id", type="integer"),
 *                 @OA\Property(property="price", type="number")
 *             }
 *         ),
 *         @OA\Property(
 *             property="allowances",
 *             type="array",
 *             @OA\Items(
 *                 required={"id"},
 *                 allOf={
 *                     @OA\Schema(
 *                         @OA\Property(property="id", type="integer"),
 *                         @OA\Property(property="price", type="number")
 *                     )
 *                 }
 *             )
 *         ),
 *         @OA\Property(property="discount", type="number"),
 *         @OA\Property(property="total", type="number")
 *     }
 * )
 * @OA\Schema(
 *     schema="BillUpdateRequest",
 *     type="object",
 *     title="Bill Request",
 *     required={"total"},
 *     properties={
 *         @OA\Property(property="status", type="string", enum={"pending","canceled","paid"}),
 *         @OA\Property(property="discount", type="integer"),
 *         @OA\Property(property="total", type="number")
 *     }
 * )
 */
class Bill extends Model
{
    use SoftDeletes;

    /*  protected static function boot()
      {
          parent::boot();
          static::addGlobalScope('isDoctor', function (Builder $builder) {
              $user=Auth::user();
              if($user->isDoctor){
                  $builder->join("consultations", "consultations.id", "=", "bills.consultation_id")
                      ->where('consultations.doctor_id', '=',Auth::id() );
              }else{
                  if ($user->parents) {
                      foreach ($user->parents as $parent) {
                          $parents[] = $parent->id;
                      }
                      $builder->join("consultations", "consultations.id", "=", "bills.consultation_id")
                          ->whereIn('consultations.doctor_id',$parents);
                  }
              }
          });
      }*/

    /**
     * @var mixed
     */
    protected $fillable = [
        'reference', 'status', 'consultation_id',
        'discount', 'total', 'appointment_id', 'payment_method', 'payment_reference', 'draft_mode'
    ];

    /**
     * Get the BillDetail records associated with the Bill.
     */
    public function billDetails()
    {
        return $this->hasMany(BillDetail::class);
    }


    /**
     * Get the BillPayments records associated with the Bill.
     */
    public function billPayments()
    {
        return $this->hasMany(BillPayment::class)->orderBy('created_at', 'desc');
    }

    public function consultation()
    {
        return $this->belongsTo('App\Consultation');
    }

    public function appointment()
    {
        return $this->belongsTo('App\Appointment');
    }
}
