<?php

namespace App\Jobs;

use App\Mail\SuggestDoctorMail;
use App\Models\Central\DoctorRecommendation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SuggestDoctorMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $recommended_doctor;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(DoctorRecommendation $recommended_doctor)
    {
        $this->recommended_doctor = $recommended_doctor;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            if ($this->recommended_doctor) {
                $MAIL_FOR_SUGGEST_DOCTOR = env('MAIL_FOR_SUGGEST_DOCTOR');
                $data = [
                    "full_name_patient" => ($this->recommended_doctor->centralPatient->last_name ?? null)
                    && ($this->recommended_doctor->centralPatient->first_name ?? null)
                        ? $this->recommended_doctor->centralPatient->last_name . " " . $this->recommended_doctor->centralPatient->first_name
                        : 'Unknown',
                    "mobile_patient" => optional($this->recommended_doctor->centralPatient)->mobile ?? null,
                    "email_patient" => optional($this->recommended_doctor->centralPatient)->email ?? null,
                    "first_name" => $this->recommended_doctor->first_name ?? null,
                    "last_name" => $this->recommended_doctor->last_name ?? null,
                    "mobile" => $this->recommended_doctor->mobile ?? null,
                    "email" => $this->recommended_doctor->email ?? null,
                    "city" => optional($this->recommended_doctor->city)->name ?? null,
                    "country" => optional($this->recommended_doctor->country)->label ?? null,
                    "speciality" => optional($this->recommended_doctor->speciality)->name_fr ?? null,
                ];
                Mail::to($MAIL_FOR_SUGGEST_DOCTOR)->send(new SuggestDoctorMail($data));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send SuggestDoctor mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
