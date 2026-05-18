<?php

namespace App\Jobs;

use App\Mail\ExternalDoctorSharingMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ExternalDoctorSharingEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var mixed
     */
    public $details;

    public function __construct($details)
    {
        $this->details = $details;
    }

    public function handle(): void
    {
        try {
            Mail::to($this->details['to'])
                ->send(new ExternalDoctorSharingMail($this->details));
        } catch (\Exception $e) {
            Log::error("Failed to send ExternalDoctorSharingMail mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
