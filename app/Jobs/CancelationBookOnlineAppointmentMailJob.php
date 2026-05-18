<?php

namespace App\Jobs;

use App\Mail\CancelationBookOnlineAppointmentMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class CancelationBookOnlineAppointmentMailJob implements ShouldQueue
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
                Mail::to($this->email)->send(new CancelationBookOnlineAppointmentMail($this->data));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send CancelationBookOnlineAppointment mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
