<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;


/**
 * Class Invoice
 * @package App
 * @OA\Schema(
 *     schema="InvoiceRequest",
 *     type="object",
 *     title="Invoice Request",
 *     required={"cabinet_id"},
 *     properties={
 *         @OA\Property(property="reference", type="string"),
 *         @OA\Property(property="status", type="string", enum={"pending","canceled","paid"}),
 *         @OA\Property(property="cabinet_id", type="integer"),
 *         @OA\Property(property="coupon_id", type="integer"),
 *         @OA\Property(property="subtotal", type="float"),
 *         @OA\Property(property="discount", type="float"),
 *         @OA\Property(property="total_tax", type="float"),
 *         @OA\Property(property="total", type="float")
 *     }
 * )
 */
use Spatie\Activitylog\Traits\LogsActivity;

class Invoice extends Model
{
    use SoftDeletes, LogsActivity;

    protected static $logAttributes = ['status', 'due_date', 'total', 'discount', 'subtotal'];
    protected static $logOnlyDirty = true;


    protected $connection;
    protected $casts = [
        'id' => 'string'
    ];
    protected $fillable = [
        'reference', 'status', 'cabinet_id',
        'coupon_id',
        'subtotal',
        'discount',
        'total_tax',
        'total',
        'payment_type',
        'central_patient_id',
        'due_date'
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
            if (empty($invoice->due_date)) {
                $invoice->due_date = \Carbon\Carbon::now()->addDays(30)->toDateString();
            }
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
        return $this->hasMany('App\Models\Central\InvoiceLine');
    }


    public function cabinet()
    {
        if ($this->cabinet_id) {
            return $this->belongsTo('App\Models\Central\Cabinet');
        }
        return null;
    }


    /**
     * Get the documents records associated with the consultation.
     */
    public function documents()
    {
        return $this->hasMany('App\Models\Central\InvoicesDocuments');
    }

    /**
     * Get the payments records associated with the invoice.
     */
    public function payments()
    {
        return $this->hasMany('App\Models\Central\Payment');
    }
}
