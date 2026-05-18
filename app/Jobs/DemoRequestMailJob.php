<?php

namespace App\Jobs;

use App\Mail\demoProRequestMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class DemoRequestMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Object request demo pro
    public $data;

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
                $mail = env('MAIL_FROM_ADDRESS');
                Mail::to($mail)->send(new demoProRequestMail($this->data));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send demoProRequest mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
