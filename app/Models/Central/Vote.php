<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Class Vote
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="VoteRequest",
 *     type="object",
 *     title="Vote Request",
 *     required={"vote","central_doctor_id"},
 *     properties={
 *         @OA\Property(property="central_doctor_id", type="string"),
 *         @OA\Property(property="vote", type="integer", enum={1,2,3,4,5}),
 *         @OA\Property(property="comments", type="string"),
 *     }
 * )
 */
class Vote extends Model
{
    protected $connection;
    protected $appends = ['patient_name'];
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'central_patient_id', 'central_doctor_id', 'vote', 'comments'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            $user->id = (string)Str::uuid();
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

    /**
     * Get the patient record associated with the vote.
     */
    public function patient()
    {
        return $this->belongsTo(CentralPatient::class, 'central_patient_id');
    }

    /**
     * Get the patient record associated with the vote.
     */
    public function doctor()
    {
        return $this->belongsTo(CentralDoctor::class, 'central_doctor_id');
    }

    public function getPatientNameAttribute()
    {
        if ($this->central_patient_id) {
            return $this->patient->first_name . ' ' . substr($this->patient->last_name, 0, 1);
        }
        return null;
    }

    public function profileMobileToArray($lang = 'fr'): array
    {
        $central_doctor = $this->doctor;
        if ($central_doctor) {
            $central_doctor_name = $lang === 'ar'
                ? ($central_doctor->name_ar ?? $central_doctor->name ?? null)
                : ($central_doctor->name ?? null);
            $central_doctor_specialities = $central_doctor->specialities()->exists()
                ? $central_doctor->specialities()->select(['specialities.id', 'name_' . $lang . ' as name'])->get()->makeHidden(['pivot'])
                : null;
            $central_doctor_array = [
                'id' => $central_doctor->id ?? null,
                'name' => $central_doctor_name ?? null,
                'specialities' => $central_doctor_specialities ?? null,
                'avatar_path' => $central_doctor->avatar_json['avatar_path'] ?? null,
                'gender' => $central_doctor->avatar_json['gender'] ?? 'male',
                'professional_status' => $central_doctor->avatar_json['professional_status'] ?? 'doctor',
                'avatar' => $central_doctor->avatar_json && $central_doctor->avatar_json['avatar_path'] ? $central_doctor->getDownloadUrl($central_doctor->avatar_json['avatar_path'], 3600) : null,
            ];
        }
        return [
            'id' => $this->id,
            'vote' => $this->vote,
            'comments' => $this->comments,
            'central_doctor' => $central_doctor_array ?? [],
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
