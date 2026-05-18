<?php

namespace App\Jobs;

use App\Mail\PackPurchaseMail;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Log;

class PackPurchaseMailJob implements ShouldQueue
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
            Mail::send(new PackPurchaseMail($this->details));
        } catch (Exception $e) {
            Log::error("Failed to send PackPurchaseMail mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
