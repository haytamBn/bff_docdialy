<?php

namespace App\Jobs;

use App\Mail\ContactUsMail;
use App\Models\Central\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class ContactUsMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $contact_us;

    public function __construct(Contact $contact_us)
    {
        $this->contact_us = $contact_us;
    }

    public function handle(): void
    {
        try {
            if ($this->contact_us) {
                $CONTACT_US_EMAIL = env('CONTACT_US_EMAIL', 'contact@docdialy.com');
                $data = [
                    "first_name" => $this->contact_us->first_name ?? null,
                    "last_name" => $this->contact_us->last_name ?? null,
                    "mobile" => $this->contact_us->mobile ?? null,
                    "email" => $this->contact_us->email ?? null,
                    "message" => $this->contact_us->message ?? null,
                    "source" => $this->contact_us->source ?? null,
                    "city" => optional($this->contact_us->city)->name ?? null,
                ];
                Mail::to($CONTACT_US_EMAIL)->send(new ContactUsMail($data));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send ContactUs email : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
