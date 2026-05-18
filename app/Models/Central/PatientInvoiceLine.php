<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class PatientInvoiceLine
 * @package App
 * @OA\Schema(
 *     schema="PatientInvoiceLineRequest",
 *     type="object",
 *     title="Invoice Line Request",
 *     required={"pack_id","price"},
 *     properties={
 *         @OA\Property(property="duration", type="integer"),
 *         @OA\Property(property="pack_id", type="integer"),
 *         @OA\Property(property="patient_invoice_id", type="string"),
 *         @OA\Property(property="price", type="float")
 *     }
 * )
 */
class PatientInvoiceLine extends Model
{

    use SoftDeletes;

    protected $connection;
    protected $fillable = [
        'duration', 'pack_id', 'patient_invoice_id', 'price'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function invoice()
    {
        if ($this->invoice_id) {
            return $this->belongsTo('App\Models\Central\PatientInvoice');
        }
        return null;
    }
}
