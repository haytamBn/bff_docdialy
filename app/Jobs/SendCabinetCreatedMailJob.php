<?php

namespace App\Jobs;

use App\Mail\SendCabinetCreatedMail;
use App\Models\Central\Cabinet;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Log;

class SendCabinetCreatedMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $cabinet;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(Cabinet $cabinet)
    {
        $this->cabinet = $cabinet;
    }

    public function handle(): void
    {
        try {
            if (!$this->cabinet) {
                return;
            }
            $care_email = env('BCC_CARE_EMAIL', 'care@docdialy.com');
            $data = [
                "name" => $this->cabinet->name ?? '-',
                "email" => $this->cabinet->email ?? '-',
                "mobile" => $this->cabinet->mobile ?? '-',
                "lang" => $this->cabinet->apps_lang ?? '-',
                "address" => $this->cabinet->address ?? '-',
                "domain" => $this->cabinet->domain ?? '-',

                "city" => optional($this->cabinet->city)->name ?? '-',
                "country" => optional(optional($this->cabinet->city)->country)->name ?? '-',

                "salesman_name" => trim(
                    (optional($this->cabinet->salesman)->first_name ?? '') . ' ' .
                    (optional($this->cabinet->salesman)->last_name ?? '')
                ) ?: '-',
                "has_full_application_access" => $this->cabinet->has_full_application_access ? 'Oui' : 'Non',
            ];
            Mail::to($care_email)->send(new SendCabinetCreatedMail($data));

        } catch (Exception $e) {
            Log::error("Failed to send SendCabinetCreated mail : " . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
