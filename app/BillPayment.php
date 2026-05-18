<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class BillPayment
 * @package App
 * @OA\Schema(
 *     schema="BillPaymentRequest",
 *     type="object",
 *     title="Bill Payment Request",
 *     required={"bill_id"},
 *     properties={
 *         @OA\Property(property="payment_method", type="string", enum={"bank_check","bank_transfer","cash_payment","bank_card"}),
 *         @OA\Property(property="payment_reference", type="string"),
 *         @OA\Property(property="bill_id", type="integer"),
 *         @OA\Property(property="total_paid", type="number")
 *     }
 * )
 *
 **/
class BillPayment extends Model
{
    protected $fillable = [
        'bill_id','total_paid','payment_method','payment_reference'
    ];
}
