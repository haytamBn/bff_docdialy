<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendBulkSMSJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    private $phone;
    private $message;
    private $tenant_id;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $phone, string $message,string $tenant_id)
    {
        $this->phone = $phone;
        $this->message = $message;
        $this->tenant_id=$tenant_id;
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function handle()
    {
        if ($this->phone && $this->message) {
            $phones=explode(",",$this->phone);
            foreach (array_unique($phones) as $value){
                $phone=validatingMoroccoPhoneNumber($value);
                if(!checkConsumptionSMS() && $phone){
                    if (bulkSMSService($phone, $this->message)) {
                        updateConsumptionSMS($this->tenant_id);
                        Log::channel('bulksms_booking')->info('tenant :' . $this->tenant_id . ' - message sent to ' . $this->phone . ' - message  : ' . $this->message);
                    } else {
                        Log::channel('bulksms_booking')->critical('tenant :' . $this->tenant_id . ' - message not sent to ' . $this->phone . ' - message  : ' . $this->message);
                    }
                }

            }
        }
    }
}
