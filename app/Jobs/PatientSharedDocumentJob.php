<?php

namespace App\Jobs;

use App\Mail\PatientSharedDocumentMail;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Log;

class PatientSharedDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var mixed
     */
    public $details;
    public $email;

    public function __construct($details)
    {
        $this->email = $details['to'];
        $this->details = $details;
    }

    public function handle(): void
    {
        try {
            if ($this->email) {
                Mail::to($this->email)->send(new PatientSharedDocumentMail($this->details));
            }
        } catch (Exception $e) {
            Log::error("Failed to send PatientSharedDocumentMail mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
