<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\App;

/**
 * Class ExternalDoctorSharingToken
 * @package App\Models\Central
 *
 * @OA\Schema(
 *     schema="ExternalDoctorSharingToken",
 *     type="object",
 *     title="External Doctor Sharing Token",
 *     description="Schema for sharing documents with external doctors",
 *     @OA\Property(property="id", type="integer", readOnly=true),
 *     @OA\Property(property="token", type="string", description="Unique sharing token"),
 *     @OA\Property(property="batch_uuid", type="string", format="uuid", description="Batch identifier for shared documents"),
 *     @OA\Property(property="email", type="string", format="email", description="Doctor's email address"),
 *     @OA\Property(property="first_name", type="string", description="Doctor's first name"),
 *     @OA\Property(property="last_name", type="string", description="Doctor's last name"),
 *     @OA\Property(property="speciality_id", type="integer", description="Linked speciality ID"),
 *     @OA\Property(property="central_patient_id", type="integer", description="Linked patient in the central system"),
 *     @OA\Property(property="expires_at", type="string", format="date-time", description="Expiration timestamp"),
 *     @OA\Property(property="isExpired", type="boolean", readOnly=true, description="Indicates whether the token has expired"),
 * )
 */
class ExternalDoctorSharingToken extends Model
{

    protected $connection;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV')=='testing' ? 'sqlite' : 'pgsql';
    }

    protected $fillable = [
        'token',
        'batch_uuid',
        'email',
        'first_name',
        'last_name',
        'speciality_id',
        'central_patient_id',
        'expires_at',
        'otp_code',
        'otp_expires_at',
        'access_token',
        'access_token_expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'access_token_expires_at' => 'datetime',
    ];

    public function centralPatient(): BelongsTo
    {
        return $this->belongsTo(CentralPatient::class);
    }

    public function speciality(): BelongsTo
    {
        return $this->belongsTo(Speciality::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CentralSharedDocuments::class, 'batch_uuid', 'batch_uuid')
            ->where('shared_with', 'external_doctor');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function setOtp()
    {
        $env = App::environment(['local', 'dev']);
        $this->otp_code = $env ? '000000' : sprintf('%06d', random_int(0, 999999));
        $this->otp_expires_at = now()->addMinutes(5);
        $this->save();
    }

    public function canResendOtp(): bool
    {
        if (!$this->otp_expires_at) {
            return true;
        }
        
        $otpSentTime = $this->otp_expires_at->subMinutes(5);
        $nextResendTime = $otpSentTime->addMinute();
        
        return now()->isAfter($nextResendTime);
    }

    public function getOtpResendCountdown(): int
    {
        if (!$this->otp_expires_at) {
            return 0;
        }
        
        $otpSentTime = $this->otp_expires_at->copy()->subMinutes(5);
        $nextResendTime = $otpSentTime->addMinute();
        $secondsRemaining = now()->diffInSeconds($nextResendTime, false);
        
        return max(0, $secondsRemaining);
    }

    public function verifyOtp($otpCode)
    {
        return $this->otp_code && $this->otp_expires_at && 
               $this->otp_expires_at->isFuture() && 
               $this->otp_code === $otpCode;
    }

    public function isOtpExpired()
    {
        return !$this->otp_expires_at || $this->otp_expires_at->isPast();
    }

    public function generateAccessToken()
    {
        $this->access_token = bin2hex(random_bytes(32));
        $this->access_token_expires_at = now()->addHour();
        $this->otp_code = null;
        $this->otp_expires_at = null;
        $this->save();
        return $this->access_token;
    }

    public function isAccessTokenValid()
    {
        return $this->access_token && $this->access_token_expires_at && 
               $this->access_token_expires_at->isFuture();
    }
}
