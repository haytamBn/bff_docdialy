<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Class PatientInvoice
 * @package App
 * @OA\Schema(
 *     schema="PatientInvoiceRequest",
 *     type="object",
 *     title="Invoice Request",
 *     required={"cabinet_id"},
 *     properties={
 *         @OA\Property(property="reference", type="string"),
 *         @OA\Property(property="status", type="string", enum={"pending","canceled","paid"}),
 *         @OA\Property(property="central_patient_id", type="integer"),
 *         @OA\Property(property="coupon_id", type="integer"),
 *         @OA\Property(property="subtotal", type="float"),
 *         @OA\Property(property="discount", type="float"),
 *         @OA\Property(property="total_tax", type="float"),
 *         @OA\Property(property="total", type="float")
 *     }
 * )
 */
class PatientInvoice extends Model
{
    use SoftDeletes;


    protected $connection;
    protected $casts = [
        'id' => 'string'
    ];
    protected $fillable = [
        'reference', 'status', 'central_patient_id',
        'coupon_id',
        'subtotal',
        'discount',
        'total_tax',
        'total',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {
            $invoice->id = (string) Str::uuid();
        });
    }

    public function getIncrementing()
    {
        return false;
    }

    public function getKeyType()
    {
        return 'string';
    }

    public function calculTotal()
    {
        $this->total_tax = ($this->subtotal - $this->discount) * env('TAXE_RATE', 20) / 100;
        $this->total = ($this->subtotal - $this->discount) + $this->total_tax;
        return $this->total;
    }


    /**
     * Get the TimeSlots records associated with the User.
     */
    public function invoiceLines()
    {
        return $this->hasMany('App\Models\Central\PatientInvoiceLine');
    }


    public function patient()
    {
        if ($this->central_patient_id) {
            return $this->belongsTo('App\Models\Central\CentralPatient');
        }
        return null;
    }

}
