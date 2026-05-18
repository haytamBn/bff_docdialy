<?php

namespace App\Jobs;

use App\Mail\VerificationEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class VerificationEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $email;
    protected $lang;
    protected $data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($email, $lang, $data)
    {
        $this->email = $email;
        $this->lang = $lang;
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
            if ($this->email && $this->lang && $this->data) {
                Mail::to($this->email)->locale($this->lang)->send(new VerificationEmail($this->data));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send Verification mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
