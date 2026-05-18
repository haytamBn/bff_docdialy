<?php

namespace App\Jobs;

use App\Mail\TeleconsultationPaymentTransactionMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class TeleconsultationPaymentTransactionMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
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
            if ($this->data) {
                $recipientEmail = env('BCC_CARE_EMAIL', 'care@docdialy.com');
                Mail::to($recipientEmail)->send(new TeleconsultationPaymentTransactionMail($this->data));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send TeleconsultationPaymentTransaction mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
