<?php

namespace App\Models\Central;

use App\Appointment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Tenancy;

class CmiResponse extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = [
        'oid', 'cabinet_id', 'appointment_id', 'trans_id', 'host_ref_num', 'err_msg', 'transaction_date',
        'response', 'status', 'callback_response', 'okfail_response', 'amount', 'merchandID',
        'central_patient_id'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo('App\Models\Central\Cabinet')->withTrashed();
    }

    /**
     * Transform the resource into an array.
     */
    public function advancedToArray(): array
    {
        $appointment_id = $this->appointment_id;
        $result = [];
        if ($appointment_id) {
            $tenant = Tenancy::find($this->cabinet->tenant_id);
            if ($tenant) {
                $result = $tenant->run(function ($tenant) use ($appointment_id) {
                    $appointment = Appointment::find($appointment_id);
                    return $appointment && $appointment->patient
                        ? [
                            'is_booked_from_website' => $appointment->is_booked_from_website,
                            'patient_name' => $appointment->patient->first_name . ' ' . $appointment->patient->last_name,
                            'patient_phone' => $appointment->patient->mobile,
                        ]
                        : [];
                });
            }
        }

        return [
            'id' => $this->id,
            'transaction_id' => $this->trans_id ?? null,
            'cabinet_name' => optional($this->cabinet)->name,
            'cabinet_email' => optional($this->cabinet)->email,
            'date' => $this->transaction_date ? Carbon::createFromFormat('d/m/Y H:i:s',
                $this->transaction_date)->timestamp : null,
            'patient_name' => $result['patient_name'] ?? null,
            'patient_phone' => $result['patient_phone'] ?? null,
            'is_booked_from_website' => $result['is_booked_from_website'] ?? null,
            'price' => isset($this->amount) ? (float) $this->amount : null,
            'commission' => isset($this->amount) ? (float) $this->amount * 12 / 100 : null,
        ];
    }

    /**
     * Transform the resource into an array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'transaction_id' => $this->trans_id ?? null,
            'cabinet_name' => optional($this->cabinet)->name,
            'cabinet_email' => optional($this->cabinet)->email,
            'date' => $this->transaction_date ? Carbon::createFromFormat('d/m/Y H:i:s',
                $this->transaction_date)->timestamp : null,
            'price' => isset($this->amount) ? (float) $this->amount : null,
            'commission' => isset($this->amount) ? (float) $this->amount * 12 / 100 : null,
        ];
    }

}
