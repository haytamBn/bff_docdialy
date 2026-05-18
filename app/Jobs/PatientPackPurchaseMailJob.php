<?php

namespace App\Jobs;

use App\Mail\PatientPackPurchaseMail;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PatientPackPurchaseMailJob implements ShouldQueue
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
            Mail::send(new PatientPackPurchaseMail($this->details));
        } catch (Exception $e) {
            Log::error("Failed to send PatientPackPurchaseMail mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
