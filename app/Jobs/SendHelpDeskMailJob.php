<?php

namespace App\Jobs;

use App\Mail\SendSupportRequestMail;
use App\Mail\SendSupportResponseMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendHelpDeskMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $details;
    public $type;
    public $email;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($details, $type)
    {
        $this->details = $details;
        $this->email = $details['to'];
        $this->type = $type;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        if ($this->details && $this->email) {
            try {
                if ($this->type === 'email_ticket_request') {

                    Mail::to($this->email)
                        ->send(new SendSupportRequestMail($this->details));
                } elseif ($this->type === 'email_ticket_response') {
                    Mail::to($this->email)
                        ->send(new SendSupportResponseMail($this->details));
                }
            } catch (\Exception $e) {
                \Log::error("Failed to send HelpDesk mail : " . $e->getMessage(), [
                    'exception' => $e
                ]);
            }
        }
    }
}