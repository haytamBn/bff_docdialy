<?php

use App\Appointment;
use App\AppointmentType;
use App\Bill;
use App\Booking;
use App\ConfigBooking;
use App\Jobs\CancelationBookOnlineAppointmentMailJob;
use App\Jobs\ConfirmationBookOnlineAppointmentMailJob;
use App\Jobs\SendSmsWarningMailJob;
use App\Models\Central\Cabinet;
use App\Models\Central\CentralAppointment;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralVaccination;
use App\Models\Central\CmiPay;
use App\Models\Central\GlobalAppointment;
use App\Models\Central\Offer;
use App\Models\Central\SpokenLanguage;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Models\Central\SuperSpeciality;
use App\Nomenclature;
use App\OnlineAppointment;
use App\Profile;
use App\ProfileDocument;
use App\User;
use App\Vaccination;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;


/**
 * Convert bytes to the unit specified by the $to parameter.
 *
 * @param  integer  $bytes  The filesize in Bytes.
 * @param  string  $to  The unit type to convert to. Accepts K, M, or G for Kilobytes, Megabytes, or Gigabytes, respectively.
 * @param  integer  $decimal_places  The number of decimal places to return.
 *
 * @return integer Returns only the number of units, not the type letter. Returns 0 if the $to unit type is out of scope.
 *
 */
function isa_convert_bytes_to_specified(int $bytes, string $to, int $decimal_places = 1): int
{
    $formulas = array(
        'K' => number_format($bytes / 1024, $decimal_places),
        'M' => number_format($bytes / 1048576, $decimal_places),
        'G' => number_format($bytes / 1073741824, $decimal_places)
    );
    return $formulas[$to] ?? 0;
}

function isa_convert_bytes_to_specified_v2(int $bytes, string $to, int $decimal_places = 1): float
{
    $units = [
        'K' => 1024,
        'M' => 1048576,
        'G' => 1073741824,
    ];

    if (!isset($units[$to])) {
        return 0;
    }

    return round($bytes / $units[$to], $decimal_places);
}

function tenantCacheFlush($additional_tags = [], $tenant_id = null, $user_id = null, $strict_tags = false)
{
    $environment = app()->environment();
    $tenant_id = $tenant_id ?: tenant('id');
    $user_id = $user_id ?: auth('api')->id();

    $base_tag = "{$environment}:tenant:{$tenant_id}:user:{$user_id}";


    $tags = empty($additional_tags) ? [$base_tag] : array_map(
        function ($tag) use ($strict_tags, $base_tag, $environment) {
            return $strict_tags ? "{$environment}:{$tag}" : "{$base_tag}:{$tag}";
        },
        (array) $additional_tags
    );
    try {
        Cache::tags($tags)->flush();
        Log::channel('cache')->info('Cache cleared');
    } catch (Exception $e) {
        Log::channel('cache')->error("Failed to flush cache: " . $e->getMessage());
    }
}


/**
 * Check if a given string is a valid UUID
 *
 * @param  string  $uuid  The string to check
 * @return  boolean
 */
function isValidUuid($uuid)
{

    if (!is_string($uuid) || (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
                $uuid) !== 1)) {
        return false;
    }

    return true;
}

/**
 * Validate Morocco phone number
 * Return formatting Morocco phone number
 *
 * @param  string  $phone  The string to check
 * @return  string
 */
function validatingMoroccoPhoneNumber(string $phone): ?string
{
    if (str_contains($phone, '-')) {

        $phone_number = explode("-", $phone);
        if ($phone_number[0] === "+212" && preg_match('/^[5-7][0-9]{8}+$/', $phone_number[1])) {

            return $phone_number[0] . $phone_number[1];

        }
    } elseif (str_starts_with($phone, '+212')) {

        $number = substr($phone, 4);

        if (empty($number)) {
            return null;
        }

        if (str_starts_with($number, '0')) {
            return null;
        }

        if (preg_match('/^[5-7][0-9]{8}$/', $number)) {
            return '+212' . $number;
        }
        return $phone;

    }

    return null;
}


/**
 * Format a phone number by removing the leading '+212' if it exists.
 *
 * This function is useful for standardizing phone numbers before storage
 * or display, ensuring that numbers do not begin with the '+212' prefix.
 *
 * @param  string  $string  The phone number string to be formatted.
 * @return string The formatted phone number without the leading '+212'.
 */
function removePrefixIfPlus212($string)
{
    // Check if the string starts with '+212'
    if (strpos($string, '+212') === 0) {
        // Remove the first four characters
        return '0' . substr($string, 4);
    }
    return $string; // Return the original string if it doesn't start with '+212'
}

/**
 * Format a phone number by removing the leading '+' character if it exists.
 *
 * This function is useful for standardizing phone numbers before storage
 * or display, ensuring that numbers do not begin with a '+' sign.
 *
 * @param  string  $string  The phone number string to be formatted.
 * @return string The formatted phone number without the leading '+'.
 */
function removeFirstCharacterIfPlus($string): string
{
    // Check if the first character is '+'
    if (isset($string[0]) && $string[0] === '+') {
        // Remove the first character
        return substr($string, 1);
    }
    return $string; // Return the original string if it doesn't start with '+'
}

/**
 * Check if a given text contains Arabic characters.
 *
 * This helper function inspects a string to determine whether it contains
 * Arabic characters based on their Unicode range. It supports standard Arabic
 * as well as additional Arabic script extensions.
 *
 * @param  string  $text  The input text to analyze.
 * @return bool Returns true if the text contains Arabic characters, otherwise false.
 *
 * Usage example:
 * ```php
 * if (isArabicText("مرحبا")) {
 *     echo "The text contains Arabic characters.";
 * } else {
 *     echo "The text does not contain Arabic characters.";
 * }
 * ```
 */
function isArabicText($text)
{
    // Check if the text contains Arabic characters using Unicode ranges
    return preg_match('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}]/u', $text) > 0;
}

/**
 * Send SMS.
 *
 * @param  string  $tel  recipient telephone.
 * @param  string  $message  message to send.
 * @param  string  $tenant_id  tenant ID of cabinet.
 *
 * @return boolean
 *
 * @throws GuzzleException
 */
function bulkSMSService(string $tel, string $message, string $tenant_id = null): bool
{
    // $client = new Client();

    $url = env('URL_BULKSMS');
    $apiKey = env('TOKEN_BULKSMS');
    $client = new Client();
    $formattedTel = removeFirstCharacterIfPlus($tel);
    Log::channel('bulksms')->info('Tel.   ------->  : ' . $formattedTel);

    $headers = [
        'X-Api-Key' => $apiKey,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json'
    ];

    $download_link = config('app.install_link');

    if (isArabicText($message)) {
        $message .= "\n\nتحميل التطبيق : " . $download_link;
        $body = json_encode([
            'recipient' => ['to' => $formattedTel], // Numéro de téléphone
            'body' => ['text' => $message, "encoding" => "UNICODE"] // Message à envoyer
        ]);
    } else {
        $message .= "\n\nTéléchargez l'app : " . $download_link;
        $body = json_encode([
            'recipient' => ['to' => $formattedTel], // Numéro de téléphone
            'body' => ['text' => $message] // Message à envoyer
        ]);
    }


    $request = new GuzzleRequest('POST', $url, $headers, $body);

    try {
        $response = $client->send($request); // Requête asynchrone

        $statusCode = $response->getStatusCode();
        $data = json_decode($response->getBody(), true);
        //Log::channel('bulksms')->info('Réponse de SMS Mode : ', $data);
        Log::channel('bulksms')->info('codestatus   ------->   ' . $statusCode);
        if (in_array($statusCode, [200, 201], true)) {
            Log::channel('bulksms')->info('response : success');
            return true;
        }

    } catch (RequestException $e) {
        if ($e->hasResponse()) {
            $response = $e->getResponse();
            $statusCode = $response->getStatusCode();
            $error = json_decode($response->getBody(), true);

            if ($statusCode === 400) {
                Log::channel('bulksms')->critical('response : Bad Request - message : ' . $error['message'] . ' - detail : ' . $error['detail'] . '  errorCode : ' . $error['errorCode']);
                return false;
            }

            if ($statusCode === 401) {
                Log::channel('bulksms')->critical('response : Unauthorized - message : ' . $error['message'] . ' - detail : ' . $error['detail'] . '  errorCode : ' . $error['errorCode']);
                return false;
            }
        }

        Log::channel('bulksms')->critical('error : Unexpected Error');

        return false;
    }
    /*
            $response = $client->request('POST', $url, [
                'form_params' => [
                    'token' => env('TOKEN_BULKSMS', 'kLMoKBwW5G2a83KYJyP9goPXI'),
                    'tel' => $tel,
                    'message' => $message
                ]
            ]);

            if($tenant_id){
                updateConsumptionSMSBooking($tenant_id);
            }
            Log::channel('bulksms_booking')->info('response 1 : success');
            return true;
    */


    /*try {
        $fields = [
            'accessToken' => env('TOKEN_BULKSMS'),
            'numero' => removeFirstCharacterIfPlus($tel),
            'message' => $message,
        ];

        $response = $client->post($url, [
            'query' => $fields,
        ]);
    }catch (Exception $e){
        Log::channel('bulksms')->info('Tel.   ----error_catch-->  : '.removeFirstCharacterIfPlus($tel));
        return false;
    }
    Log::channel('bulksms')->info('code response : '.$response->getStatusCode());
    if ($response->getStatusCode() === 200) {
        Log::channel('bulksms')->info('response : success');
        return true;
    }

    Log::channel('bulksms')->critical('response : failed');
    return false;*/
    return false;
}

/*function bulkSMSService(string $tel, string $message,string $tenant_id =null): bool
{
    // $client = new Client();
    $url = env('URL_BULKSMS', 'https://bulksms.ma/developer/sms/send');

    $fields = [
        'token' => env('TOKEN_BULKSMS'),
        'tel' => $tel,
        'message' => $message,
    ];

    $client = new Client();

    $response = $client->get($url, [
        'query' => $fields,
    ]);

    if ($response->getStatusCode() === 200) {
        Log::channel('bulksms')->info('response : success');
        return true;
    }

    Log::channel('bulksms')->critical('response : failed');
    return false;
}*/

/**
 * @param  integer  $size  The filesize in Bytes
 * @return array return
 */
function check_size(int $size): array
{

    $tenantID = tenancy()->getTenant('id');
    $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);


    $pack_limit = 0;
    //$consumption=isa_convert_bytes_to_specified($size,'G',10);
    $consumption = $size;
    $current_timestamp = Carbon::now()->timestamp;

    $subscription = Subscription::firstWhere([
        ['isActive', 1],
        ['cabinet_id', $cabinet->id],
        ['start_date', '<', $current_timestamp],
        ['end_date', '>', $current_timestamp],
    ]);
    $consumption += $subscription->storage_size;
    $offer = Offer::find($subscription->offer_id);
    $pack_limit += $offer->storage_size;


    if ($consumption <= ($pack_limit * 1073741824)) {
        $result['offerID'] = $subscription->id;
        $result['packID'] = 0;
        $result['can_uploaded'] = true;
        return $result;
    } else {
        $subscriptionPacks = SubscriptionPack::where([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
        ])->get();

        foreach ($subscriptionPacks as $subscriptionPack) {
            if ($subscriptionPack->pack->packObject->object === 'STORAGE') {
                $consumption += $subscriptionPack->pack_limit;
                $pack_limit += $subscriptionPack->pack->pack_limit;
                if (($pack_limit * 1073741824) >= $consumption) {
                    $result['offerID'] = 0;
                    $result['packID'] = $subscriptionPack->id;
                    $result['can_uploaded'] = true;
                    return $result;
                }

                $result['offerID'] = 0;
                $result['packID'] = 0;
                $result['can_uploaded'] = false;
                return $result;
            }
        }
        $result['offerID'] = 0;
        $result['packID'] = 0;
        $result['can_uploaded'] = false;
        return $result;

    }
    return false;
}


/**
 * @return boolean Return true if subscription is valid.
 */
function check_subscription_offer()
{
    $tenantID = tenant('id');
    $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);


    $current_timestamp = Carbon::now()->timestamp;

    $subscription = Subscription::firstWhere([
        ['isActive', 1],
        ['cabinet_id', $cabinet->id],
        ['start_date', '<', $current_timestamp],
        ['end_date', '>', $current_timestamp],
    ]);

    if ($subscription) {
        return true;
    }

    return false;
}

/**
 * @return array Return offer/pack number limit of users,consumption users, number of users activated
 */
function consumption_users()
{
    $tenantID = tenant('id');
    $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

    $pack_limit = 0;
    $consumption = 0;
    $current_timestamp = Carbon::now()->timestamp;

    $subscription = Subscription::firstWhere([
        ['isActive', 1],
        ['cabinet_id', $cabinet->id],
        ['start_date', '<', $current_timestamp],
        ['end_date', '>', $current_timestamp],
    ]);

    if ($subscription) {
        $consumption += $subscription->nbr_users;
        $offer = Offer::find($subscription->offer_id);
        $pack_limit += $offer->nbr_users;
    }


    $subscriptionPacks = SubscriptionPack::where([
        ['isActive', 1],
        ['cabinet_id', $cabinet->id],
        ['start_date', '<', $current_timestamp],
        ['end_date', '>', $current_timestamp],
    ])->get();
    foreach ($subscriptionPacks as $subscriptionPack) {
        if ($subscriptionPack->pack->packObject->object && $subscriptionPack->pack->packObject->object === 'USER') {
            $consumption += $subscriptionPack->pack_limit;
            $pack_limit += $subscriptionPack->pack->pack_limit;
        }
    }

    $count = User::where('active', 1)->count();
    return [
        'limit_users' => $pack_limit,
        'consumption' => $consumption,
        'user_activated' => $count
    ];
}


function unsetData($data)
{
    unset($data['gatewayurl'], $data['secretKey']);
    return $data;
}


function hashValue($data)
{
    $params = new CmiPay();
    $params->secretKey = env('CMI_SECRET_KEY');
    $storeKey = $params->secretKey;
    $data = unsetData($data);
    $postParams = array();
    foreach ($data as $key => $value) {
        array_push($postParams, $key);
    }
    natcasesort($postParams);

    $hashval = "";
    foreach ($postParams as $param) {
        $paramValue = trim(html_entity_decode(preg_replace("/\n$/", "", $data[$param]), ENT_QUOTES, 'UTF-8'));
        $escapedParamValue = str_replace("|", "\\|", str_replace("\\", "\\\\", $paramValue));
        $escapedParamValue = preg_replace('/document(.)/i', 'document.', $escapedParamValue);

        $lowerParam = strtolower($param);
        if ($lowerParam != "hash" && $lowerParam != "encoding") {
            $hashval = $hashval . $escapedParamValue . "|";
        }
    }


    $escapedStoreKey = str_replace("|", "\\|", str_replace("\\", "\\\\", $storeKey));
    $hashval = $hashval . $escapedStoreKey;

    $calculatedHashValue = hash('sha512', $hashval);
    $hash = base64_encode(pack('H*', $calculatedHashValue));

    return $hash;
}

function convertData(CmiPay $params)
{
    $jsonContent = $params->toJson();
    $data = (array) json_decode($jsonContent);
    foreach ($data as $key => $value) {
        $data[$key] = trim(html_entity_decode($value));
    }
    return $data;
}


function generateReferenceFromNomenclature(Bill $invoice)
{

    if ($invoice->reference) {
        return $invoice->reference;
    }
    $nomenclatures = Nomenclature::all();
    $unique_ref_found = false;
    $unique_ref = "";
    $counter = 0;
    $i = 1;
    if ($nomenclatures->isNotEmpty()) {
        $nomenclature = $nomenclatures->first();
        switch ($nomenclature->algorithm) {
            case 'timestamping':
                while (!$unique_ref_found) {
                    $counter = $nomenclature->initial_counter + $i;
                    if (strlen((string) $counter) < 4) {
                        $ref = sprintf("%'.04d", $counter);
                        $unique_ref = strtoupper($nomenclature->root) . '' . date("Ymd") . '' . $ref;
                    } else {
                        $unique_ref = strtoupper($nomenclature->root) . '' . date("Ymd") . '' . $counter;
                    }
                    $bill = Bill::firstWhere('reference', $unique_ref);
                    if (!$bill) {
                        $unique_ref_found = true;
                    }
                    $i++;
                }

                break;

            case 'numeric':
                while (!$unique_ref_found) {
                    $counter = $nomenclature->initial_counter + $i;

                    if (strlen((string) $counter) < $nomenclature->number_of_digits) {
                        $ref = sprintf("%'.0" . $nomenclature->number_of_digits . "d", $counter);
                        $unique_ref = strtoupper($nomenclature->root) . '' . $ref;
                    } else {
                        $unique_ref = strtoupper($nomenclature->root) . '' . $counter;
                    }
                    $bill = Bill::firstWhere('reference', $unique_ref);
                    if (!$bill) {
                        $unique_ref_found = true;
                    }
                    $i++;
                }
                break;

            case 'alphanumeric':

                while (!$unique_ref_found) {
                    $ref = Str::random(12);
                    $unique_ref = strtoupper($nomenclature->root) . '' . strtoupper($ref);

                    $bill = Bill::firstWhere('reference', $unique_ref);
                    if (!$bill) {
                        $unique_ref_found = true;
                    }
                }
                break;
        }

        $invoice->reference = $unique_ref;
        $invoice->save();
        $nomenclature->initial_counter = $counter;
        $nomenclature->save();
    } else {
        while (!$unique_ref_found) {
            $maxBillRef = DB::table('bills')->select(DB::raw("max(REGEXP_REPLACE(COALESCE(reference::character varying, '0'), '[^0-9]*' ,'0')::numeric) as maxref"))->first();
            if ($maxBillRef->maxref > 0) {
                $unique_ref = $maxBillRef->maxref + $i;

            } else {
                $unique_ref = $i;
            }
            //$unique_ref = 'F' . date("Ymd") . date("His");
            $bill = Bill::firstWhere('reference', $unique_ref);
            if (!$bill) {
                $unique_ref_found = true;
            }
        }

        $invoice->reference = $unique_ref;
        $invoice->save();
    }


    return $unique_ref;
}


/**
 * Send an email to confirm or cancel an appointment
 *
 * @param  Appointment  $appointment
 * @param $tenantId
 *
 */
function sendMailBookOnlineAppointment(Appointment $appointment, $tenantId)
{

    $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
    $tenantHost = $cabinet->domain;

    $mail = ($appointment->patient->email) ? $appointment->patient->email : null;
    $details = [
        'firstname' => $appointment->patient->first_name,
        'civility' => $appointment->patient->civility,
        'doctor' => 'Dr ' . $appointment->doctor->last_name . ' ' . $appointment->doctor->first_name,
        'appointment_date' => Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL'),
        'cabinet' => $cabinet->name,
        'address' => $cabinet->address,
        'city' => optional($cabinet->city)->name
    ];
    if ($appointment->status == 'planned' && $mail) {
        ConfirmationBookOnlineAppointmentMailJob::dispatch($mail, $details);
    } elseif ($appointment->status == 'canceled' && $mail) {
        CancelationBookOnlineAppointmentMailJob::dispatch($mail, $details);
    }
}

/**
 * @return boolean Return true if the limit  authorized of patients insertions  exceeded.
 */
function checkConsumptionPatient()
{

    $tenantID = tenant('id');
    $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

    $pack_limit = 0;
    $consumption = 0;
    $current_timestamp = Carbon::now()->timestamp;

    $subscription = Subscription::firstWhere([
        ['isActive', 1],
        ['cabinet_id', $cabinet->id],
        ['start_date', '<', $current_timestamp],
        ['end_date', '>', $current_timestamp],
    ]);

    $consumption += $subscription->nbr_patients;
    $offer = Offer::find($subscription->offer_id);
    $pack_limit += $offer->nbr_patients;

    $subscriptionPacks = SubscriptionPack::where([
        ['isActive', 1],
        ['cabinet_id', $cabinet->id],
    ])->get();
    foreach ($subscriptionPacks as $subscriptionPack) {
        if ($subscriptionPack->pack->packObject->object === 'PATIENT') {
            $consumption += $subscriptionPack->pack_limit;
            $pack_limit += $subscriptionPack->pack->pack_limit;
        }
    }
    return $consumption >= $pack_limit;
}

/**
 * Check is null or empty string
 *
 * @param  string  $str
 *
 * @return boolean Return true if is null or empty string.
 *
 */
function IsNullOrEmptyString(string $str): bool
{
    return (!isset($str) || trim($str) === '');
}


/**
 * @return boolean Return true if the permitted limit for sending text messages is exceeded.
 */
function checkConsumptionSMS(): bool
{

    $tenantID = tenant('id');
    $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

    $pack_limit = 0;
    $consumption = 0;
    $current_timestamp = Carbon::now()->timestamp;

    $subscription = Subscription::firstWhere([
        ['isActive', 1],
        ['cabinet_id', $cabinet->id],
        ['start_date', '<', $current_timestamp],
        ['end_date', '>', $current_timestamp],
    ]);

    $consumption += $subscription->nbr_sms ?? 0;
    $offer = Offer::find($subscription->offer_id);
    $pack_limit += $offer->nbr_sms;

    $subscriptionPacks = SubscriptionPack::where([
        ['isActive', 1],
        ['cabinet_id', $cabinet->id],
    ])->get();
    foreach ($subscriptionPacks as $subscriptionPack) {
        if ($subscriptionPack->pack->packObject->object === 'SMS') {
            $consumption += $subscriptionPack->pack_limit;
            $pack_limit += $subscriptionPack->pack->pack_limit;
        }
    }
    return $consumption >= $pack_limit;
}

/**
 * warining mail function
 */
function notifySmsWarning(Cabinet $cabinet, Subscription $subscription, Offer $offer, $subscriptionPacks = null): void
{
    $pack_limit = 0;
    $consumption = 0;

    $consumption += $subscription->nbr_sms ?? 0;
    $pack_limit += $offer->nbr_sms;

    if ($subscriptionPacks) {
        foreach ($subscriptionPacks as $subscriptionPack) {
            $consumption += $subscriptionPack->pack_limit;
            $pack_limit += $subscriptionPack->pack->pack_limit;
        }
    }

    $count_sms = ($pack_limit - $consumption);

    $limit = [50, 25];

    if (in_array($count_sms, $limit)) {
        $details = [
            'cabinet_name' => $cabinet->name,
            'to' => $cabinet->email,
            'consumption' => $count_sms,
        ];

        SendSmsWarningMailJob::dispatch($details);
    }
}

/**
 * update consumption sms in subscription offer or packs
 * @param  bool  $decrement
 * @param  string  $tenant_id
 * @return true
 */
function updateConsumptionSMS(string $tenant_id, bool $decrement = false): bool
{
    //$tenantID = tenant('id');
    $cabinet = Cabinet::firstWhere('tenant_id', $tenant_id);
    if ($cabinet) {
        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ]);

        $offer = Offer::find($subscription->offer_id);
        if ($offer->nbr_sms > $subscription->nbr_sms) {
            if ($decrement) {
                --$subscription->nbr_sms;
            } else {
                ++$subscription->nbr_sms;
            }
            $subscription->save();
            notifySmsWarning($cabinet, $subscription, $offer);
        } else {
            $subscriptionPacks = SubscriptionPack::where([
                ['isActive', 1],
                ['cabinet_id', $cabinet->id],
                ['unit', 'SMS'],
            ])->orderBy('id')->get();
            foreach ($subscriptionPacks as $subscriptionPack) {

                if ($subscriptionPack->pack_limit < $subscriptionPack->pack->pack_limit) {
                    if ($decrement) {
                        --$subscriptionPack->pack_limit;
                    } else {
                        ++$subscriptionPack->pack_limit;
                    }
                    $subscriptionPack->save();
                    notifySmsWarning($cabinet, $subscription, $offer, $subscriptionPacks);
                    return true;
                }

            }
        }

    }
    return true;
}

/**
 * update consumption booking sms in subscription offer or packs
 * @param  bool  $decrement
 * @param  string  $tenant_id
 * @return true
 */
function updateConsumptionSMSBooking(string $tenant_id, bool $decrement = false): bool
{
    //$tenantID = tenant('id');
    $cabinet = Cabinet::firstWhere('tenant_id', $tenant_id);
    if ($cabinet) {
        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ]);
        if ($subscription) {
            if ($decrement) {
                --$subscription->nbr_sms_booking;
            } else {
                ++$subscription->nbr_sms_booking;
            }
            $subscription->save();
        }
    }
    return true;
}


function typeAppointment(AppointmentType $type_appointment): array
{
    return [
        'isAtHome' => $type_appointment->isAtHome ?? 0,
        'isRemote' => $type_appointment->isRemote ?? 0,
        'inOffice' => !$type_appointment->isAtHome && !$type_appointment->isRemote ?? 0
    ];
}

function appointmentTypeLabel(AppointmentType $type_appointment): ?string
{
    if ($type_appointment->isAtHome) {
        return 'at_home';
    } elseif ($type_appointment->isRemote) {
        return 'teleconsultation';
    } else {
        return 'office';
    }
}

function utf8($codepoint)
{
    // 200E = ltr mark    // 200F = rtl mark
    return json_decode('"\u' . $codepoint . '"');
}

function rtl($string)
{
    return utf8('200f') . $string . utf8('200e');
}


function getCountryFullName($lang, $label)
{
    return Lang::get("countries." . strtoupper($label) . ".name", [], $lang);
}

function updateCentralDoctorProfileJson(Profile $profile): bool
{
    $tenant_id = tenant('id');

    $central_doctor = CentralDoctor::query()
        ->where('tenant_id', $tenant_id)
        ->where('tenant_doctor_id', $profile->user_id)
        ->first();

    if (!$central_doctor || !$tenant_id) {
        return false;
    }

    $profile_data = [
        'presentation' => $profile->presentation ?? null,
        'presentation_ar' => $profile->presentation_ar ?? null,
        'first_practice_year' => $profile->first_practice_year ?? null,
        'facebook' => $profile->facebook ?? null,
        'instagram' => $profile->instagram ?? null,
        'youtube' => $profile->youtube ?? null,
        'linkedin' => $profile->linkedin ?? null,
    ];

    $central_doctor->profile_json = $profile_data;
    return $central_doctor->save();
}

function updateCentralDoctorProfileAvatarJson(User $user): bool
{
    $tenant_id = tenant('id');

    $central_doctor = CentralDoctor::query()
        ->where('tenant_id', $tenant_id)
        ->where('tenant_doctor_id', $user->id)
        ->first();

    if (!$central_doctor || !$user || !$tenant_id) {
        return false;
    }

    $avatar_data = [
        'avatar_path' => $user->avatar_path ?? null,
        'gender' => $user->gender ?? null,
        'size' => $user->size ?? null,
        'website' => $user->website ?? null,
        'position' => $user->position ?? null,
        'booking_email' => $user->booking_email ?? null,
        'address' => $user->address ?? null,
        'address_ar' => $user->address_ar ?? null,
        'office_location' => $user->office_location ?? null,
        'professional_status' => $user->professional_status ?? 'doctor',
    ];

    $central_doctor->avatar_json = $avatar_data;
    return $central_doctor->save();
}

function updateCentralDoctorProfileDocumentJson(ProfileDocument $profile_document): bool
{
    $user = User::find($profile_document->profile->user_id);
    $tenant_id = tenant('id');

    $central_doctor = CentralDoctor::query()
        ->where('tenant_id', $tenant_id)
        ->where('tenant_doctor_id', $user->id)
        ->first();

    if (!$central_doctor || !$user || !$tenant_id) {
        return false;
    }

    $profile = Profile::with('documents')->where('user_id', $user->id)->first();
    if (!$profile) {
        return false;
    }

    $profile_documents = $profile->documents;

    $central_doctor->profile_documents_json = $profile_documents->toArray();
    return $central_doctor->save();
}


function getFreeSlots(CentralDoctor $central_doctor)
{
    $dates = [
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday',
        'sunday'
    ];

    $tenant_doctor = User::find($central_doctor->tenant_doctor_id);
    if (!$tenant_doctor) {
        return false;
    }

    $appointment_types = AppointmentType::where('bookOnline', 1)
        ->where('isActive', 1)
        ->where('doctor_id', $central_doctor->tenant_doctor_id)
        ->get();
    if (!$appointment_types) {
        return false;
    }

    $order_by = ["isOffice", "isRemote", "isAtHome"];

    $appointment_types = $appointment_types->sortBy(function ($appointment_type) use ($order_by) {
        $flag = $appointment_type->bookingToArray()['flag'] ?? null;
        return array_search($flag, $order_by);
    });

    foreach ($appointment_types as $appointment_type) {
        $types = [];

        foreach ($dates as $date) {
            $types[] = getFreeSlotsPerType($appointment_type, $date, $tenant_doctor);
        }
        $data[] = [
            'access_from' => $tenant_doctor->access_from,
            'access_to' => $tenant_doctor->access_to,
            'type' => $appointment_type->bookingToArray(),
            'type_freeslots' => $types,
        ];
    }

    return $data ?? [];
}


function getFreeSlotsPerType($type, string $date, User $tenant_doctor): array
{
    $day_name = $date;
    $freeSlots = [];

    $booking = Booking::with('configBookings')
        ->where('doctor_id', $tenant_doctor->id)
        ->where('day', $day_name)->first();

    if ($booking) {
        $config_booking = $booking->configBookings() ? $booking->configBookings()->where('appointment_type_id',
            $type->id)->first() : null;

        if ($config_booking) {
            $startedTime = Carbon::createFromTimestamp($config_booking->start_date)->startOfDay();
            $endedTime = Carbon::createFromTimestamp($config_booking->start_date);
        } else {
            $startedTime = Carbon::now()->startOfDay();
            $endedTime = Carbon::now();
        }

        $booking_startedTime = Carbon::createFromTimestamp($booking->start_time);
        $booking_endedTime = Carbon::createFromTimestamp($booking->end_time);
        $startedTime->hour($booking_startedTime->get('hour'))->minute($booking_startedTime->get('minute'));
        $endedTime->hour($booking_endedTime->get('hour'))->minute($booking_endedTime->get('minute'))->second(0)->millisecond(0);

        $periodSlots = CarbonPeriod::since($startedTime)->minutes($type->duration)->until($endedTime->subMillisecond());

        foreach ($periodSlots as $slot) {
            $slot_start_time = $slot->copy();
            $slot_end_time = $slot->copy()->addMinutes($type->duration)->subSecond();

            if ($config_booking) {
                $config_bookings = ConfigBooking::where('booking_id', $booking->id)
                    ->where('appointment_type_id', $type->id)
                    ->where('start_date', '<=', $config_booking->start_date)
                    ->where('end_date', '>=', $config_booking->start_date)
                    ->whereBetween('time', [$slot_start_time->toTimeString(), $slot_end_time->toTimeString()])
                    ->first();
            } else {
                $config_bookings = ConfigBooking::where('booking_id', $booking->id)
                    ->where('appointment_type_id', $type->id)
                    ->whereBetween('time', [$slot_start_time->toTimeString(), $slot_end_time->toTimeString()])
                    ->first();
            }
            if (!$config_bookings) {
                $freeSlots[] = $slot_start_time->format('H:i:s');
            }
        }

        $general_config_booking = ConfigBooking::where('appointment_type_id', $type->id)->first();

        $start_date = $general_config_booking ? $general_config_booking->start_date : Carbon::parse($tenant_doctor->active_from)->timestamp;
        $end_date = $general_config_booking ? $general_config_booking->end_date : Carbon::parse($tenant_doctor->active_to)->timestamp;

        return [
            'date' => $booking->day,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'slots' => $freeSlots
        ];
    }
    return [
        'date' => $date,
        'start_date' => null,
        'end_date' => null,
        'slots' => $freeSlots
    ];
}

function formatBookingJsonForIndex(array $booking_json): array
{
    $now = Carbon::now();
    $tomorrow = (clone $now)->addDay()->startOfDay();

    $now_day = strtolower($now->format('l'));
    $tomorrow_day = strtolower($tomorrow->format('l'));

    $now_timestamp = $now->timestamp;
    $tomorrow_timestamp = $tomorrow->timestamp;

    $now_time = $now->format('H:i:s');
    $tomorrow_time = $tomorrow->format('H:i:s');

    $slots_today = [];
    $slots_tomorrow = [];

    if (!empty($booking_json)) {
        $booking_data = $booking_json[0]['type_freeslots'];

        foreach ($booking_data as $booking) {
            $start_date = $booking['start_date'];
            $end_date = $booking['end_date'];
            $booking_date = $booking['date'];
            $slots = $booking['slots'];

            if ($now_timestamp > $start_date && $now_timestamp < $end_date && $booking_date === $now_day) {
                foreach ($slots as $slot) {
                    if ($now_time <= $slot) {
                        $slots_today[] = $now->copy()->setTimeFromTimeString($slot)->timestamp;
                    }
                }
            }

            if ($tomorrow_timestamp > $start_date && $tomorrow_timestamp < $end_date && $booking_date === $tomorrow_day) {
                foreach ($slots as $slot) {
                    if ($tomorrow_time <= $slot) {
                        $slots_tomorrow[] = $tomorrow->copy()->setTimeFromTimeString($slot)->timestamp;
                    }
                }
            }
        }
    }

    return [
        [
            'date' => $now_timestamp,
            'slots' => $slots_today
        ],
        [
            'date' => $tomorrow_timestamp,
            'slots' => $slots_tomorrow
        ]
    ];
}

function formatBookingJsonToFetchAllFreeSlotsNotOptimized($id, array $booking_json, array $dates, int $type_id): array
{
    $result = [];
    $now = Carbon::now();
    $filtered_dates = collect($dates)->map(function ($date) {
        return Carbon::parse((int) $date)->startOfDay()->timestamp;
    });

    if (!empty($booking_json)) {
        foreach ($booking_json as $booking) {
            if ($booking['type']['id'] != $type_id) {
                continue;
            }

            $access_from = $booking['access_from'];
            $access_to = $booking['access_to'];
            $type_free_slots = [];

            foreach ($booking['type_freeslots'] as $type_free_slot) {
                $slot_day = strtolower($type_free_slot['date']);
                $start_date = $type_free_slot['start_date'];
                $end_date = $type_free_slot['end_date'];
                $slots = $type_free_slot['slots'];

                foreach ($filtered_dates as $timestamp) {
                    $date = Carbon::createFromTimestamp($timestamp);
                    $day_name = strtolower($date->format('l'));

                    if ($slot_day === $day_name && $timestamp >= $start_date && $timestamp <= $end_date) {
                        $date_slots = [];

                        foreach ($slots as $slot) {
                            $slot_time = $date->copy()->setTimeFromTimeString($slot);
                            $slot_timestamp = $slot_time->timestamp;
                            $slot_end_time = $slot_time->copy()->addMinutes($booking['type']['duration'] ?? 30)->subSecond()->timestamp;

                            if ($slot_time->lt($now)) {
                                continue;
                            }

                            $appointments = GlobalAppointment::where('central_doctor_id', $id)
                                ->where(function ($query) use ($slot_timestamp, $slot_end_time) {
                                    $query->whereBetween('start_date', [(int) $slot_timestamp, (int) $slot_end_time])
                                        ->orwhere(function ($query) use ($slot_timestamp, $slot_end_time) {
                                            $query->where('start_date', '>=', (int) $slot_timestamp)
                                                ->where('end_date', '<=', (int) $slot_end_time);
                                        })
                                        ->orWhere(function ($query) use ($slot_timestamp, $slot_end_time) {
                                            $query->where('start_date', '<', (int) $slot_timestamp)
                                                ->where('end_date', '>', (int) $slot_end_time);
                                        });
                                })
                                ->exists();

                            if ($slot_time->between(
                                    $date->copy()->setTimeFromTimeString($access_from),
                                    $date->copy()->setTimeFromTimeString($access_to)
                                ) && !$appointments) {
                                $date_slots[] = $slot_timestamp;
                            }
                        }


                        if (!empty($date_slots)) {
                            $type_free_slots[] = [
                                'date' => $timestamp,
                                'slots' => $date_slots
                            ];
                        }
                    }
                }
            }

            if (!empty($type_free_slots)) {
                usort($type_free_slots, static function ($a, $b) {
                    return $a['date'] <=> $b['date'];
                });
                return [
                    'access_from' => $access_from,
                    'access_to' => $access_to,
                    'type_id' => $booking['type']['id'],
                    'type_free_slots' => $type_free_slots
                ];
            }
        }
    }

    return $result;
}

function formatBookingJsonToFetchAllFreeSlots($id, array $booking_json, array $dates, int $type_id): array
{
    $now = Carbon::now();
    $filtered_dates = collect($dates)->map(function ($date) {
        return Carbon::createFromTimestamp($date);
    });

    if ($filtered_dates->isEmpty()) {
        return [];
    }

    $min_date = $filtered_dates->min()->copy()->startOfDay();
    $max_date = $filtered_dates->max()->copy()->endOfDay();

    $appointments = GlobalAppointment::where('central_doctor_id', $id)
        ->where(function ($query) use ($min_date, $max_date) {
            $query->whereBetween('start_date', [$min_date->timestamp, $max_date->timestamp])
                ->orWhereBetween('end_date', [$min_date->timestamp, $max_date->timestamp])
                ->orWhere(function ($q) use ($min_date, $max_date) {
                    $q->where('start_date', '<', $min_date->timestamp)
                        ->where('end_date', '>', $max_date->timestamp);
                });
        })
        ->get(['start_date', 'end_date']);

    // Index appointments by Y-m-d day string
    $busy_index = [];
    foreach ($appointments as $appointment) {
        $start_day = Carbon::createFromTimestamp($appointment->start_date)->format('Y-m-d');
        $busy_index[$start_day][] = [
            'start' => $appointment->start_date,
            'end' => $appointment->end_date,
        ];
    }

    $isSlotBusy = function (int $start, int $end) use ($busy_index) {
        $day = Carbon::createFromTimestamp($start)->format('Y-m-d');
        foreach ($busy_index[$day] ?? [] as $slot) {
            if (
                ($start >= $slot['start'] && $start < $slot['end']) ||
                ($end > $slot['start'] && $end <= $slot['end']) ||
                ($start <= $slot['start'] && $end >= $slot['end'])
            ) {
                return true;
            }
        }
        return false;
    };

    $booking = collect($booking_json)->firstWhere('type.id', $type_id);
    if (!$booking) {
        return [];
    }

    $access_from = $booking['access_from'];
    $access_to = $booking['access_to'];
    $duration = $booking['type']['duration'] ?? 30;
    $type_free_slots = [];

    foreach ($booking['type_freeslots'] as $type_free_slot) {
        $slot_day = strtolower($type_free_slot['date']);
        $start_date = $type_free_slot['start_date'];
        $end_date = $type_free_slot['end_date'];
        $slots = $type_free_slot['slots'];

        foreach ($filtered_dates as $date) {
            $timestamp = $date->timestamp;
            $day_name = strtolower($date->format('l'));

            if ($slot_day !== $day_name || $timestamp < $start_date || $timestamp > $end_date) {
                continue;
            }

            $date_slots = [];
            $access_from_time = $date->copy()->setTimeFromTimeString($access_from);
            $access_to_time = $date->copy()->setTimeFromTimeString($access_to);

            foreach ($slots as $slot) {
                $slot_time = $date->copy()->setTimeFromTimeString($slot);
                $slot_timestamp = $slot_time->timestamp;
                $slot_end_time = $slot_time->copy()->addMinutes($duration)->subSecond()->timestamp;

                if ($slot_time->lt($now)) {
                    continue;
                }

                if ($slot_time->between($access_from_time, $access_to_time) && !$isSlotBusy($slot_timestamp,
                        $slot_end_time)) {
                    $date_slots[] = $slot_timestamp;
                }
            }
            $type_free_slots[] = [
                'date' => $timestamp,
                'slots' => !empty($date_slots) ? $date_slots : [],
            ];
        }
    }


    usort($type_free_slots, static function ($a, $b) {
        return $a['date'] <=> $b['date'];
    });
    return [
        'access_from' => $access_from,
        'access_to' => $access_to,
        'type_id' => $type_id,
        'type_free_slots' => $type_free_slots,
    ];
}

function fillJsonFieldsCentralDoctor($central_doctor, $user_id)
{
    $user = User::find($user_id);
    if ($user) {
        $profile = Profile::with([
            'certifications',
            'conventions',
            'documents',
            'other_places'
        ])->where('user_id', $user->id)->first();
        $appointments = AppointmentType::where([
            ['isActive', 1],
            ['bookOnline', 1],
            ['doctor_id', $user->id]
        ])->get();
        if ($appointments) {
            $appointments = $appointments->map(function ($appointment_type) {
                $flag = $appointment_type->bookingToArray()['flag'] ?? null;
                $appointment_type->flag = $flag;
                return $appointment_type;
            });
        }
        if ($profile) {

            $profile_data = [
                'presentation' => $profile->presentation ?? null,
                'presentation_ar' => $profile->presentation_ar ?? null,
                'first_practice_year' => $profile->first_practice_year ?? null,
                'facebook' => $profile->facebook ?? null,
                'instagram' => $profile->instagram ?? null,
                'youtube' => $profile->youtube ?? null,
                'linkedin' => $profile->linkedin ?? null,
            ];

            $certifications = $profile->certifications()
                ->select('certifications.id', 'certifications.label', 'certifications.year')
                ->get()
                ->toArray();

            $conventions = $profile->conventions()
                ->select('conventions.id', 'conventions.label')
                ->get()
                ->toArray();

            $languages_ids = DB::table('profiles_languages')->where('profile_id', $profile->id)->pluck('language_id');
            $languages = SpokenLanguage::whereIn('id', $languages_ids)->get();

            $other_places = $profile->other_places()
                ->select('other_places.id', 'other_places.label')
                ->get()
                ->toArray();

            $super_specialities_id = DB::table('profiles_super_specialities')->where('profile_id',
                $profile->id)->pluck('super_speciality_id');
            $super_specialities = SuperSpeciality::whereIn('id', $super_specialities_id)->get();
            $profile_documents = $profile->documents->toArray();


        }
        $avatar_data = [
            'avatar_path' => $user->avatar_path ?? null,
            'gender' => $user->gender ?? null,
            'size' => $user->size ?? null,
            'website' => $user->website ?? null,
            'position' => $user->position ?? null,
            'booking_email' => $user->booking_email ?? null,
            'address' => $user->address ?? null,
            'address_ar' => $user->address_ar ?? null,
            'office_location' => $user->office_location ?? null,
            'professional_status' => $user->professional_status ?? 'doctor',
        ];

        $config_care_acts = $user->configCustomCareAct;
    }
    $slots = getFreeSlots($central_doctor);
    // $slots_v2 = fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $user);


    $central_doctor->care_acts_json = $config_care_acts ?? null;
    $central_doctor->avatar_json = $avatar_data ?? null;
    $central_doctor->booking_json = $slots ?? null;
    $central_doctor->profile_json = $profile_data ?? null;
    $central_doctor->profile_certifications_json = $certifications ?? null;
    $central_doctor->profile_conventions_json = $conventions ?? null;
    $central_doctor->profile_languages_json = $languages ?? null;
    $central_doctor->profile_other_places_json = $other_places ?? null;
    $central_doctor->profile_super_specialities_json = $super_specialities ?? null;
    $central_doctor->profile_documents_json = $profile_documents ?? null;
    $central_doctor->appointment_types_json = $appointments ?? null;

    $central_doctor->save();

}

function fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $tenant_doctor)
{
    $dates = [
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday',
        'sunday'
    ];


    $appointment_types = AppointmentType::where('bookOnline', 1)
        ->where('isActive', 1)
        ->where('doctor_id', $central_doctor->tenant_doctor_id)
        ->get();
    if (!$appointment_types) {
        return false;
    }

    $order_by = ["isOffice", "isRemote", "isAtHome"];

    $appointment_types = $appointment_types->sortBy(function ($appointment_type) use ($order_by) {
        $flag = $appointment_type->bookingToArray()['flag'] ?? null;
        return array_search($flag, $order_by);
    });

    foreach ($appointment_types as $appointment_type) {
        $types = [];

        foreach ($dates as $date) {
            $day_name = $date;
            $freeSlots = [];

            $booking = Booking::where('doctor_id', $tenant_doctor->id)
                ->where('day', $day_name)->first();

            if ($booking) {

                $startedTime = Carbon::now()->startOfDay();
                $endedTime = Carbon::now();

                $booking_startedTime = Carbon::createFromTimestamp($booking->start_time);
                $booking_endedTime = Carbon::createFromTimestamp($booking->end_time);
                $startedTime->hour($booking_startedTime->get('hour'))->minute($booking_startedTime->get('minute'));
                $endedTime->hour($booking_endedTime->get('hour'))->minute($booking_endedTime->get('minute'))->second(0)->millisecond(0);

                $periodSlots = CarbonPeriod::since($startedTime)->minutes($appointment_type->duration)->until($endedTime->subMillisecond());

                foreach ($periodSlots as $slot) {
                    $slot_start_time = $slot->copy();
                    $slot->copy()->addMinutes($appointment_type->duration)->subSecond();
                    $freeSlots[] = $slot_start_time->format('H:i:s');
                }

                $types[] = [
                    'date' => $booking->day,
                    'start_date' => Carbon::parse($tenant_doctor->active_from)->timestamp,
                    'end_date' => Carbon::parse($tenant_doctor->active_to)->timestamp,
                    'slots' => $freeSlots
                ];
            } else {
                $types[] = [
                    'date' => $date,
                    'start_date' => null,
                    'end_date' => null,
                    'slots' => $freeSlots
                ];
            }
        }
        $data[] = [
            'access_from' => $tenant_doctor->access_from,
            'access_to' => $tenant_doctor->access_to,
            'type' => $appointment_type->bookingToArray(),
            'type_freeslots' => $types,
        ];
    }


    return $data ?? [];

    // $central_doctor->booking_json = $slots ?? null;

    // $central_doctor->save();

}


// This function help you to generate slug for a doctor based on informations like specialities and city country ....
// doctor can be doctor professor or cabinet
function doctorSlug($doctor, $specialitiesName, $lang)
{
    $slug = count($specialitiesName) > 0
        ? Str::slug(implode(" ", array_slice($specialitiesName, 0, 3)), '-')
        : '';

    $prefixes = [
        'doctor' => 'dr-',
        'professor' => 'pr-',
    ];

    $prefix = $prefixes[$doctor->professional_status ?? ''] ?? '';

    $slug = isset($doctor) && isset($doctor->city) && isset($doctor->city->country) && isset($doctor->city->country->name) ? $slug . "/" . getCountryFullName($lang,
            $doctor->city->country->name) : $slug;
    $slug = $doctor->city->name ? $slug . "/" . $doctor->city->name : $slug;
    $slug = $slug . "/" . $prefix . (($lang === 'ar' && $doctor->name_ar) ? Str::slug($doctor->name_ar,
            '-') : Str::slug($doctor->name, '-'));
    $slug = "$slug?doctor=$doctor->id";

    return $slug;
}

function checkExpiredOnlineAppointmentRDVsFromTenant()
{
    $now_timestamp = Carbon::now()->timestamp;

    OnlineAppointment::where('status', 'pending')
        ->where('start_date', '<=', $now_timestamp)
        ->chunk(500, function ($appointments_chunk) {
            $central_appointment_ids = [];

            foreach ($appointments_chunk as $appointment) {
                $appointment->status = 'expired';
                $appointment->save();

                if ($appointment->central_appointment_id) {
                    $central_appointment_ids[] = $appointment->central_appointment_id;
                }
            }

            if (!empty($central_appointment_ids)) {
                CentralAppointment::whereIn('id', $central_appointment_ids)
                    ->update(['status' => 'expired']);
            }
        });
}

function checkExpiredCentralAppointmentRDVsFromCentral()
{
    $now_timestamp = Carbon::now()->timestamp;

    CentralAppointment::where('status', 'pending')
        ->where('start_date', '<=', $now_timestamp)
        ->update(['status' => 'expired']);

}

function addVaccinationsToUsers($users_id)
{
    $central_vaccinations = CentralVaccination::all();
    Vaccination::withTrashed()
        ->whereIn('user_id', $users_id)
        ->restore();

    foreach ($users_id as $userId) {
        $user_vaccinations = Vaccination::where('user_id', $userId)
            ->get()
            ->keyBy('vaccination_parent_id');
        foreach ($central_vaccinations as $central) {
            if (!isset($user_vaccinations[$central->id])) {
                $vaccination = Vaccination::create([
                    'name' => $central->name,
                    'manufacturer' => $central->manufacturer ?? null,
                    'description' => $central->description ?? null,
                    'threshold' => $central->threshold ?? 0,
                    'margin' => $central->margin ?? 0,
                    'age_years' => $central->age_years ?? 0,
                    'age_days' => $central->age_days ?? 0,
                    'age_months' => $central->age_months ?? 0,
                    'gender' => $central->gender ?? 'any',
                    'is_active' => true,
                    'is_system' => true,
                    'vaccination_parent_id' => $central->id,
                    'user_id' => $userId,
                    'family_name' => $central->family_name,
                    'parent_id' => null,
                ]);
                $user_vaccinations[$central->id] = $vaccination;
            }
        }
        foreach ($central_vaccinations as $central) {
            if (!$central->parent_id) {
                continue;
            }

            $child = $user_vaccinations[$central->id] ?? null;
            $parent = $user_vaccinations[$central->parent_id] ?? null;

            if ($child && $parent && $child->parent_id !== $parent->id) {
                $child->parent_id = $parent->id;
                $child->save();
            }
        }
    }

    \Log::info("Running addVaccinationsToUsers for users " . implode(', ', $users_id) . " due to role change");
}

function removeVaccinationsToUsers($users_id)
{
    Vaccination::whereIn('user_id', $users_id)->delete();
    \Log::info("Running removeVaccinationsToUsers for users " . implode(', ', $users_id) . " due to role change");
}

/**
 * Truncate text safely for push notifications
 * Supports UTF-8 (Arabic, French, English)
 * Removes invisible uni code characters
 *
 * @param  string  $text
 * @param  int  $limit
 * @return string
 */
function truncateText(string $text, int $limit = 150): string
{
    $content = strip_tags($text);

    if (class_exists('Normalizer')) {
        $content = Normalizer::normalize($content, Normalizer::FORM_C);
    }

    $content = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $content);

    $content = trim($content);

    return Str::limit($content, $limit);
}

function truncateWords(string $text, int $wordCount = 5): string
{
    $content = strip_tags($text);

    if (class_exists('Normalizer')) {
        $content = Normalizer::normalize($content, Normalizer::FORM_C);
    }

    $content = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $content);
    $content = trim($content);

    $words = preg_split('/\s+/u', $content);
    $limited = array_slice($words, 0, $wordCount);

    return implode(' ', $limited) . '...';
}