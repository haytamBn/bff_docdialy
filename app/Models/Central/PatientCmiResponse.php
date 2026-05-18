<?php

namespace App\Models\Central;

use App\Appointment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientCmiResponse extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = [
        'oid', 'central_patient_id', 'pack_id', 'trans_id', 'host_ref_num', 'err_msg', 'transaction_date',
        'response', 'status', 'callback_response', 'okfail_response', 'amount', 'merchandID'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo('App\Models\Central\CentralPatient')->withTrashed();
    }

    /**
     * Transform the resource into an array.
     */

    /**
     * Transform the resource into an array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'transaction_id' => $this->trans_id ?? null,
            'patient_name' => optional($this->patient)->first_name .' '.optional($this->patient)->last_name,
            'patient_email' => optional($this->patient)->email,
            'date' => $this->transaction_date ? Carbon::createFromFormat('d/m/Y H:i:s', $this->transaction_date)->timestamp : null,
            'price' => isset($this->amount) ? (float)$this->amount : null,
            'commission' => isset($this->amount) ? (float)$this->amount * 12 / 100 : null,
        ];
    }
}
