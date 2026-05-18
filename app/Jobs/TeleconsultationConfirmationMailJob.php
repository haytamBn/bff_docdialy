<?php

namespace App\Jobs;

use App\Mail\TeleconsultationConfirmation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class TeleconsultationConfirmationMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $email;
    protected $data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($email, $data)
    {
        $this->email = $email;
        $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            if ($this->email && $this->data) {
                Mail::to($this->email)->send(new TeleconsultationConfirmation($this->data));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send TeleconsultationConfirmation mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
