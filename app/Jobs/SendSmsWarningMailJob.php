<?php

namespace App\Jobs;

use App\Mail\SendSmsWarningMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendSmsWarningMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $details;
    public $email;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($details)
    {
        $this->details = $details;
        $this->email = $details['to'];
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            if ($this->details && $this->email) {
                Mail::to($this->email)
                    ->send(new SendSmsWarningMail ($this->details));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send SendSmsWarning mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}