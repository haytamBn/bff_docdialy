<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Appointment;
use App\Bill;
use App\BillPayment;
use App\Consultation;
use App\Http\Controllers\Controller;
use App\Jobs\ConfirmationBookOnlineAppointmentMailJob;
use App\Jobs\CreateNotificationJob;
use App\Jobs\PackPurchaseMailJob;
use App\Jobs\SubscriptionPurchaseMailJob;
use App\Jobs\TeleconsultationConfirmationMailJob;
use App\Jobs\TeleconsultationPaymentTransactionMailJob;
use App\Models\Central\Cabinet;
use App\Models\Central\CentralAppointment;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CmiPay;
use App\Models\Central\CmiResponse;
use App\Models\Central\Invoice;
use App\Models\Central\Offer;
use App\Models\Central\Pack;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\OnlineAppointment;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Redirect;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Tenancy;

/**
 * Class CmiPayController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="CMI payment",
 *     description="API Endpoints of CMI payment"
 * )
 */
class CmiPayController extends Controller
{


    function __construct()
    {
    }


    public function teleconsultationPay($roomId)
    {

        $rdv = Appointment::firstWhere('reference_payment', $roomId);
        if (!$rdv) {
            return ResponseBuilder::asError(404)->withMessage('appointment not found')->build();
        }
        $tenantId = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
        $tenantHost = $cabinet->domain;

        $startRDV = Carbon::createFromTimestamp($rdv->start_date);
        $endRDV = Carbon::createFromTimestamp($rdv->end_date);

        $ref = $rdv->teleconsultation;
        $prestation = $rdv->type->name;
        $price = $rdv->type->price;
        $patient = $rdv->patient;
        $doctor = User::firstWhere('id', $rdv->doctor_id);
        $isPaid = $rdv->teleconsultationIsPaid;

        $params = new CmiPay();
        if (App::environment('local')) {
            $appUrl = env('CMI_RES_BASE_URL');
        } else {
            $appUrl = $tenantHost;
        }
        $desc = 'Rendez-vouz avec Cabinet ' . $cabinet->name . ' le ' . $startRDV;
        $urlOKFAIL = 'https://' . $appUrl . '/api/' . $tenantId . '/cmi/okfail';
        $urlCALLBACK = 'https://' . $appUrl . '/api/cmi/tele_callback';
        $rnd = microtime();

        $params->gatewayurl = env('CMI_BASE_URL');
        $params->clientid = env('CMI_CLIENT_ID');
        $params->tel = '05000000';
        $params->email = $patient->email;
        $params->billToName = $patient->first_name . ' ' . $patient->last_name;
        $params->billToCompany = $cabinet->name;
        $params->billToStreet1 = $rdv->patient->address ? $rdv->patient->address : '';
        $params->billToStateProv = '';
        $params->billToPostalCode = '00000';
        $params->billToCity = '';
        $params->billToCountry = 'MA';
        $params->description = $desc;
        $params->oid = $roomId;
        $params->tid = $tenantId;
        $params->currency = '504';
        $params->amount = $price;
        $params->okUrl = $urlOKFAIL;
        $params->callbackUrl = $urlCALLBACK;
        $params->failUrl = $urlOKFAIL;
        // $params->shopurl = $shopUrl;
        $params->encoding = 'UTF-8';
        $params->storetype = '3D_PAY_HOSTING';
        $params->hashAlgorithm = 'ver3';
        $params->tranType = 'PreAuth';
        $params->refreshtime = '5';
        $params->lang = 'fr';
        $params->rnd = $rnd;

        $data = $this->convertData($params);
        $hash = $this->hashValue($data);
        $data['HASH'] = $hash;
        $data = $this->unsetData($data);


        $cr = CmiResponse::firstWhere('oid', $roomId);
        if (!$cr) {
            $cmiResponse = new CmiResponse();
            $cmiResponse->oid = $rdv->reference_payment;
            $cmiResponse->appointment_id = $rdv->id;
            $cmiResponse->cabinet_id = $cabinet->id;
            $cmiResponse->status = 'pending';
            $cmiResponse->save();
        }

        if ($cr && $cr->status === 'paid') {
            $formattedDate = Carbon::now()->format('d/m/Y');
            $formattedTime = Carbon::now()->format('H:i');
            if ($cr->transaction_date) {
                $carbonDateTime = Carbon::createFromFormat('d/m/Y H:i:s', $cr->transaction_date);

                $formattedDate = $carbonDateTime->format('d/m/Y');
                $formattedTime = $carbonDateTime->format('H:i');
            }

            $data = [
                'date' => $formattedDate ?? null,
                'time' => $formattedTime ?? null,
                'transaction_number' => $cr->trans_id ?? null,
                'amount' => number_format($price, 2, ',', ' '),
                'patient_name' => $patient->last_name . ' ' . $patient->first_name ?? null,
                'cabinet_name' => $cabinet->name ?? null,
                'is_booked_from_website' => $cr->advancedToArray()['is_booked_from_website']
            ];
            TeleconsultationPaymentTransactionMailJob::dispatch($data);
        }

        $result = [
            'prestation' => $prestation,
            'price' => number_format($price, 2, ',', ' '),
            'patient' => $patient->first_name . ' ' . $patient->last_name,
            'doctor' => $doctor->first_name . ' ' . $doctor->last_name,
            'start_date' => $rdv->start_date,
            'end_date' => $rdv->end_date,
            'ref_payment' => $ref,
            'data' => $data,
            'isPaid' => $isPaid,
            'isRemote' => $rdv->type->isRemote,
            'gender' => $patient->civility,
            'cabinet' => $cabinet->name,
            'cmi_url' => env('CMI_BASE_URL', 'https://testpayment.cmi.co.ma/fim/est3Dgate'),
        ];

        return ResponseBuilder::asSuccess()->withData($result)->build();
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
            if ($lowerParam !== "hash" && $lowerParam !== "encoding") {
                $hashval = $hashval . $escapedParamValue . "|";
            }
        }


        $escapedStoreKey = str_replace("|", "\\|", str_replace("\\", "\\\\", $storeKey));
        $hashval = $hashval . $escapedStoreKey;

        $calculatedHashValue = hash('sha512', $hashval);
        $hash = base64_encode(pack('H*', $calculatedHashValue));

        return $hash;
    }

    function unsetData($data)
    {
        unset($data['gatewayurl'], $data['secretKey']);
        return $data;
    }

    public function AppointmentPay($AppointmentId)
    {

        $rdv = Appointment::firstWhere('reference_payment', $AppointmentId);
        $tenantId = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
        $tenantHost = $cabinet->domain;
        $startRDV = Carbon::createFromTimestamp($rdv->start_date);
        $endRDV = Carbon::createFromTimestamp($rdv->end_date);

        $ref = $rdv->reference_payment;
        $prestation = $rdv->type->name;
        $price = $rdv->type->price;
        $patient = $rdv->patient;
        $doctor = User::firstWhere('id', $rdv->doctor_id);
        $isPaid = $rdv->isPaid;

        $params = new CmiPay();
        if (App::environment('local')) {
            $appUrl = env('CMI_RES_BASE_URL');
        } else {
            $appUrl = $tenantHost;
        }
        $desc = 'Rendez-vouz avec Cabinet ' . $cabinet->name . ' le ' . $startRDV;
        $urlOKFAIL = 'https://' . $appUrl . '/api/' . $tenantId . '/cmi/okfail';
        //$urlCALLBACK = 'https://' . $appUrl . '/api/cmi/tele_callback';
        $urlCALLBACK = 'https://' . $appUrl . '/api/cmi/appointment_pay_callback';
        $rnd = microtime();

        $params->gatewayurl = env('CMI_BASE_URL');
        $params->clientid = env('CMI_CLIENT_ID');
        $params->tel = '05000000';
        $params->email = $patient->email;
        $params->billToName = $patient->first_name . ' ' . $patient->last_name;
        $params->billToCompany = $cabinet->name;
        $params->billToStreet1 = $rdv->patient->address ? $rdv->patient->address : '';
        $params->billToStateProv = '';
        $params->billToPostalCode = '00000';
        $params->billToCity = '';
        $params->billToCountry = 'MA';
        $params->description = $desc;
        $params->oid = $rdv->reference_payment;
        $params->tid = $tenantId;
        $params->currency = '504';
        $params->amount = $price;
        $params->okUrl = $appUrl;
        $params->callbackUrl = $urlCALLBACK;
        $params->failUrl = $urlOKFAIL;
        $params->encoding = 'UTF-8';
        $params->storetype = '3D_PAY_HOSTING';
        $params->hashAlgorithm = 'ver3';
        $params->tranType = 'PreAuth';
        $params->refreshtime = '5';
        $params->lang = 'fr';
        $params->rnd = $rnd;

        $data = $this->convertData($params);
        $hash = $this->hashValue($data);
        $data['HASH'] = $hash;
        $data = $this->unsetData($data);


        $cr = CmiResponse::firstWhere([['oid', $ref], ['cabinet_id', $cabinet->id]]);

        if (!$cr && $cr == null) {
            $cmiResponse = new CmiResponse();
            $cmiResponse->oid = $rdv->reference_payment;
            $cmiResponse->appointment_id = $rdv->id;
            $cmiResponse->cabinet_id = $cabinet->id;
            $cmiResponse->status = 'pending';
            $cmiResponse->save();
        }

        $result = [
            'prestation' => $prestation,
            'price' => number_format($price, 2, ',', ' '),
            'patient' => $patient->first_name . ' ' . $patient->last_name,
            'doctor' => $doctor->first_name . ' ' . $doctor->last_name,
            'start_date' => $rdv->start_date,
            'end_date' => $rdv->end_date,
            'ref_payment' => $ref,
            'data' => $data,
            'isPaid' => $isPaid,
            'cmi_url' => env('CMI_BASE_URL'),
            'gender' => $patient->civility,
            'cabinet' => $cabinet->name,
        ];

        return ResponseBuilder::asSuccess()->withData($result)->build();
    }

    public function okFail($id, Request $request)
    {
        $tenantId = $id;
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
        $tenantHost = $cabinet->domain;
        $postData = $request->all();
        if ($postData) {
            unset($postData['/8f8c7966-ace2-46d3-95ad-28299df9cdb3/cmi/okfail']);
            $actualHash = hashValue($postData);
            $retrievedHash = $postData["HASH"];
            //if ($retrievedHash == $actualHash && $postData["ProcReturnCode"] == "00") {
            if ($postData["ProcReturnCode"] == "00") {
                $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);
                if ($cmiResponse) {
                    if (isset($postData['merchantID'])) {
                        $cmiResponse->merchandID = $postData['merchantID'];
                    }
                    if (isset($postData['Response'])) {
                        $cmiResponse->response = $postData['Response'];
                    }
                    if (isset($postData['ErrMsg'])) {
                        $cmiResponse->err_msg = $postData['ErrMsg'];
                    }
                    if (isset($postData)) {
                        $cmiResponse->okfail_response = $postData;
                    }
                    $cmiResponse->save();
                }
                $response = "success"; // HASH is successfull
            } else {
                $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);
                if ($cmiResponse) {
                    if (isset($postData['merchantID'])) {
                        $cmiResponse->merchandID = $postData['merchantID'];
                    }
                    if (isset($postData['Response'])) {
                        $cmiResponse->response = $postData['Response'];
                    }
                    if (isset($postData['ErrMsg'])) {
                        $cmiResponse->err_msg = $postData['ErrMsg'];
                    }
                    if (isset($postData)) {
                        $cmiResponse->okfail_response = $postData;
                    }
                    $cmiResponse->save();
                }
                $response = "Security Alert. The digital signature is not valid";
            }
        } else {
            $response = "error"; // No Data POST
        }
        if (App::environment('local')) {
            $appUrl = env('APP_URL');
        } else {
            $appUrl = $tenantHost;
        }
        if (strpos($postData['callbackUrl'], 'tele_callback') !== false) {
            if ($response === 'success') {
                return Redirect::away('https://' . $appUrl . '/cart/checkout/' . $postData['oid']);
            } else {
                return Redirect::away('https://' . $appUrl . '/cart/checkout/' . $postData['oid']);
            }
        } else {
            if ($response === "success") {
                return Redirect::away('https://' . $appUrl . '/subscriptions/invoices?_oid=C098DhEu3827djd82347828947du&ref=' . $postData['oid']);
            } else {
                //return Redirect::away('https://' . $appUrl . '/subscriptions/invoices?_oid=C098DhEu3827djd82347828947du&ref=' . $postData['oid']);
                return Redirect::away('https://' . $appUrl . '/cart?_oid=C098DhEu3827djd062347828947du&response=' . $response);
            }
        }

        // return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function teleconsultationCallback(Request $request)
    {
        $postData = $request->all();
        if ($postData) {
            unset($postData['/cmi/tele_callback']);
            $actualHash = hashValue($postData);
            $retrievedHash = $postData["HASH"];

            if ($retrievedHash == $actualHash && $_POST["ProcReturnCode"] == "00") {

                $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);
                if ($cmiResponse) {
                    if (isset($postData['merchantID'])) {
                        $cmiResponse->merchandID = $postData['merchantID'];
                    }
                    if (isset($postData['TransId'])) {
                        $cmiResponse->trans_id = $postData['TransId'];
                    }
                    if (isset($postData['amount'])) {
                        $cmiResponse->amount = $postData['amount'];
                    }
                    if (isset($postData['HostRefNum'])) {
                        $cmiResponse->host_ref_num = $postData['HostRefNum'];
                    }
                    if (isset($postData['ErrMsg'])) {
                        $cmiResponse->err_msg = $postData['ErrMsg'];
                    }
                    if (isset($postData['EXTRA_TRXDATE'])) {
                        $cmiResponse->transaction_date = $postData['EXTRA_TRXDATE'];
                    }
                    if (isset($postData['Response'])) {
                        $cmiResponse->response = $postData['Response'];
                    }
                    if (isset($postData)) {
                        $cmiResponse->callback_response = $postData;
                    }
                    $cmiResponse->status = 'paid';
                    $cmiResponse->save();
                }

                $tenant_id = $postData['tid'];
                $tenant = Tenancy::find($tenant_id);
                $roomId = $postData['oid'];
                $hostRefNum = $cmiResponse->host_ref_num;
                $appointment = $tenant->run(function () use ($roomId, $hostRefNum) {
                    // logic about teleconsultation pack
                    $appointment = Appointment::firstWhere('reference_payment', $roomId);
                    $appointment->teleconsultationIsPaid = true;
                    $appointment->isPaid = true;
                    $appointment->save();

                    $consultation = new Consultation();
                    $consultation->doctor_id = $appointment->doctor_id;
                    $consultation->patient_id = $appointment->patient_id;
                    $consultation->appointment_id = $appointment->id;

                    $userForm = $appointment->doctor->form;
                    $consultation->data = $userForm['json'];
                    $consultation->save();


                    $bill = new Bill();
                    $bill->appointment_id = $appointment->id;
                    $bill->consultation_id = $consultation->id;
                    $bill->status = 'paid';
                    $bill->payment_method = 'bank_card';
                    $bill->payment_reference = $hostRefNum;
                    if ($bill->save()) {
                        $appointementPrice = $appointment->type->price ? $appointment->type->price : 0;
                        $total = $appointementPrice;

                        $bill->billDetails()->create([
                            'category' => 'appointment_type',
                            'product_id' => $appointment->type->id,
                            'bill_id' => $bill->id,
                            'price' => $appointementPrice,
                        ]);


                        $bill->total = $total;
                        $bill->discount = 0;
                        $bill->save();
                        $payment = new BillPayment();
                        $payment->bill_id = $bill->id;
                        $payment->total_paid = $total;
                        $payment->payment_method = 'bank_card';
                        $payment->payment_reference = $hostRefNum;
                        $payment->save();
                        generateReferenceFromNomenclature($bill);
                    }

                    return $appointment;
                });
                $this->sendMailAppointment($roomId, $tenant_id);

                // $emailSent = $this->sendMailTeleconsultation($appointment, tenant('id'));
                // Storage::disk('local')->put('test4.txt', $emailSent);

                $response = "ACTION=POSTAUTH";
            } else {

                $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);

                if ($cmiResponse) {
                    if (isset($postData)) {
                        $cmiResponse->okfail_response = $postData;
                    }
                    $cmiResponse->save();
                }


                if ($retrievedHash == $actualHash && $postData["ProcReturnCode"] == "99") {
                    $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);
                    if ($cmiResponse) {
                        if (isset($postData)) {
                            $cmiResponse->okfail_response = $postData;
                        }
                        if (isset($postData['merchantID'])) {
                            $cmiResponse->merchandID = $postData['merchantID'];
                        }
                        if (isset($postData['Response'])) {
                            $cmiResponse->response = $postData['Response'];
                        }
                        if (isset($postData['ErrMsg'])) {
                            $cmiResponse->err_msg = $postData['ErrMsg'];
                        }
                        if (isset($postData['Response'])) {
                            $cmiResponse->status = $postData['Response'];
                        }
                        $cmiResponse->save();
                    }
                }
                $response = "FAILURE";
            }
        } else {
            $response = "No Data POST";
        }

        echo $response;
    }

    /*
     * Helper functions.
     */

    public function sendMailAppointment($roomId, $tenantId)
    {
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
        $tenant = Tenancy::find($tenantId);
        $tenantHost = $cabinet->domain;

        $appointment = $tenant->run(function () use ($roomId, $cabinet) {
            $appointment = Appointment::firstWhere('reference_payment', $roomId);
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
            if (App::environment('local')) {
                $appUrl = env('APP_URL');
            } else {
                $appUrl = $cabinet->domain;

            }
            if ($mail) {
                if ($appointment->teleconsultation) {
                    $online_appointment = OnlineAppointment::where('appointment_id', $appointment->id)->first();
                    $central_doctor = CentralDoctor::where('tenant_doctor_id', $online_appointment->doctor_id)->first();
                    $appointment_date = Carbon::createFromTimestamp($online_appointment->start_date)->format('d/m/Y \à H:i');
                    $notification_data = [
                        [
                            'type' => 'appointment',
                            'central_appointment_id' => $online_appointment->central_appointment_id ?? null,
                            'central_patient_id' => $online_appointment->central_patient_id ?? null,
                            'tenant_id' => $central_doctor ? $central_doctor->tenant_id : null,
                            'title' => 'appointment_paid',
                            'content' => 'Votre rendez-vous avec le Dr.' . optional($central_doctor)->name . ' prévu le ' . $appointment_date . ' a été confirmé. Un lien sécurisé vous sera envoyé par mail pour rejoindre la téléconsultation',
                            'push_notifiable_id' => $online_appointment->central_appointment_id ?? null,
                            'push_notifiable_type' => CentralAppointment::class,
                            'fcm_token' => optional($online_appointment->central_patient)->fcm_token ?? null,
                            'status' => 'confirmé',
                            'push_notification_title' => 'Docdialy : Rendez-vous payé' ?? null,
                        ]
                    ];
                    CreateNotificationJob::dispatch($notification_data);
                    $details['url'] = 'https://' . $appUrl . '/teleconsultation/' . $appointment->teleconsultation;
                    TeleconsultationConfirmationMailJob::dispatch($mail, $details);
                } else {
                    ConfirmationBookOnlineAppointmentMailJob::dispatch($mail, $details);
                }

            }
        });
    }

    public function AppointmentPaymentCallback(Request $request)
    {
        $postData = $request->all();
        if ($postData) {
            unset($postData['/cmi/appointment_pay_callback']);
            $actualHash = hashValue($postData);
            $retrievedHash = $postData["HASH"];
            if ($retrievedHash == $actualHash && $_POST["ProcReturnCode"] == "00") {

                $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);
                if ($cmiResponse) {
                    if (isset($postData['merchantID'])) {
                        $cmiResponse->merchandID = $postData['merchantID'];
                    }
                    if (isset($postData['TransId'])) {
                        $cmiResponse->trans_id = $postData['TransId'];
                    }
                    if (isset($postData['amount'])) {
                        $cmiResponse->amount = $postData['amount'];
                    }
                    if (isset($postData['HostRefNum'])) {
                        $cmiResponse->host_ref_num = $postData['HostRefNum'];
                    }
                    if (isset($postData['ErrMsg'])) {
                        $cmiResponse->err_msg = $postData['ErrMsg'];
                    }
                    if (isset($postData['EXTRA_TRXDATE'])) {
                        $cmiResponse->transaction_date = $postData['EXTRA_TRXDATE'];
                    }
                    if (isset($postData['Response'])) {
                        $cmiResponse->response = $postData['Response'];
                    }
                    if (isset($postData)) {
                        $cmiResponse->callback_response = $postData;
                    }
                    $cmiResponse->status = 'paid';
                    $cmiResponse->save();
                }

                $tenant_id = $postData['tid'];
                $tenant = Tenancy::find($tenant_id);
                $reference_payment = $postData['oid'];
                $appointment = $tenant->run(function () use ($reference_payment, $tenant_id) {
                    // logic about teleconsultation pack
                    $appointment = Appointment::firstWhere('reference_payment', $reference_payment);
                    if ($appointment) {
                        $appointment->isPaid = true;
                        if ($appointment->status == 'pending_confirmation') {
                            $appointment->status = 'planned';
                        }
                        $appointment->save();
                        sendMailBookOnlineAppointment($appointment, $tenant_id);
                    }
                    $consultation = new Consultation();
                    $consultation->doctor_id = $appointment->doctor_id;
                    $consultation->patient_id = $appointment->patient_id;
                    $consultation->appointment_id = $appointment->id;

                    $userForm = $appointment->doctor->form;
                    $consultation->data = $userForm['json'];
                    $consultation->save();


                    $bill = new Bill();
                    $bill->appointment_id = $appointment->id;
                    $bill->consultation_id = $consultation->id;
                    $bill->status = 'paid';

                    if ($bill->save()) {
                        $appointementPrice = $appointment->type->price ? $appointment->type->price : 0;
                        $total = $appointementPrice;

                        $bill->billDetails()->create([
                            'category' => 'appointment_type',
                            'product_id' => $appointment->type->id,
                            'bill_id' => $bill->id,
                            'price' => $appointementPrice,
                        ]);

                        $bill->total = $total;
                        $bill->discount = 0;
                        $bill->save();

                        generateReferenceFromNomenclature($bill);
                    }

                    return $appointment;
                });


                // $emailSent = $this->sendMailTeleconsultation($appointment, tenant('id'));
                // Storage::disk('local')->put('test4.txt', $emailSent);

                $response = "ACTION=POSTAUTH";
            } else {

                $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);

                if ($cmiResponse) {
                    if (isset($postData)) {
                        $cmiResponse->okfail_response = $postData;
                    }
                    $cmiResponse->save();
                }


                if ($retrievedHash == $actualHash && $postData["ProcReturnCode"] == "99") {
                    $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);
                    if ($cmiResponse) {
                        if (isset($postData)) {
                            $cmiResponse->okfail_response = $postData;
                        }
                        if (isset($postData['merchantID'])) {
                            $cmiResponse->merchandID = $postData['merchantID'];
                        }
                        if (isset($postData['Response'])) {
                            $cmiResponse->response = $postData['Response'];
                        }
                        if (isset($postData['ErrMsg'])) {
                            $cmiResponse->err_msg = $postData['ErrMsg'];
                        }
                        if (isset($postData['Response'])) {
                            $cmiResponse->status = $postData['Response'];
                        }
                        $cmiResponse->save();
                    }
                }
                $response = "FAILURE";
            }
        } else {
            $response = "No Data POST";
        }

        echo $response;
    }

    public function callback(Request $request)
    {
        $postData = $request->all();
        if ($postData) {
            unset($postData['/cmi/callback']);
            $actualHash = hashValue($postData);
            $retrievedHash = $postData["HASH"];

            if ($retrievedHash == $actualHash && $_POST["ProcReturnCode"] == "00") {

                $invoice = Invoice::firstWhere('reference', $postData['oid']);
                $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);

                if ($cmiResponse) {
                    if (isset($postData['merchantID'])) {
                        $cmiResponse->merchandID = $postData['merchantID'];
                    }
                    if (isset($postData['TransId'])) {
                        $cmiResponse->trans_id = $postData['TransId'];
                    }
                    if (isset($postData['amount'])) {
                        $cmiResponse->amount = $postData['amount'];
                    }
                    if (isset($postData['HostRefNum'])) {
                        $cmiResponse->host_ref_num = $postData['HostRefNum'];
                    }
                    if (isset($postData['ErrMsg'])) {
                        $cmiResponse->err_msg = $postData['ErrMsg'];
                    }
                    if (isset($postData['EXTRA_TRXDATE'])) {
                        $cmiResponse->transaction_date = $postData['EXTRA_TRXDATE'];
                    }
                    if (isset($postData['Response'])) {
                        $cmiResponse->response = $postData['Response'];
                    }
                    if (isset($postData)) {
                        $cmiResponse->callback_response = $postData;
                    }
                    $cmiResponse->status = 'paid';
                    $cmiResponse->save();
                }


                // logic about teleconsultation pack
                $invoice->status = 'paid';
                $current_timestamp = Carbon::now()->timestamp;

                if ($invoice->save()) {
                    foreach ($invoice->invoiceLines as $invoiceLine) {

                        $subscription = Subscription::firstWhere([
                            ['isActive', 1],
                            ['cabinet_id', $invoice->cabinet_id]
                        ]);
                        switch ($invoiceLine->category) {
                            case 'offer':
                                if ($subscription) {
                                    $exceeded_minutes = $this->calculateExceededMinutesInTeleconsultation($subscription);
                                    if ($subscription->offer_id == $invoiceLine->product_id) {
                                        $end_date = Carbon::createFromTimestamp(max($current_timestamp,
                                            $subscription->end_date))->addMonths($invoiceLine->duration)->subDay();
                                        $subscription->end_date = $end_date->timestamp;
                                        if ($exceeded_minutes > 0) {
                                            $subscription->nbr_minutes_teleconsultation = $exceeded_minutes;
                                            $invoiceLine->description =
                                                "minutes_deducted__" . $exceeded_minutes;
                                            $invoiceLine->save();
                                        } else {
                                            $subscription->nbr_minutes_teleconsultation = 0;
                                        }
                                        $subscription->save();
                                    } else {
                                        $end_date = Carbon::now()->addMonths($invoiceLine->duration)->subDay();

                                        $offer = Offer::firstWhere('id', $invoiceLine->product_id);

                                        Subscription::where('cabinet_id',
                                            $invoice->cabinet_id)->update(['isActive' => 0]);
                                        tenantCacheFlush('me');
                                        $new_subscription = new Subscription([
                                            "offer_id" => $invoiceLine->product_id,
                                            "cabinet_id" => $invoice->cabinet_id,
                                            "start_date" => $current_timestamp,
                                            "end_date" => $end_date->timestamp,
                                            "price" => $invoiceLine->price,
                                            "nbr_patients" => $subscription->nbr_patients,
                                            "nbr_users" => $subscription->nbr_users,
                                            "storage_size" => $subscription->storage_size,
                                            "nbr_sms" => 0,
                                            "isActive" => 1,
                                        ]);
                                        if ($exceeded_minutes > 0) {
                                            $new_subscription->nbr_minutes_teleconsultation = $exceeded_minutes;
                                            $invoiceLine->description =
                                                "minutes_deducted__" . $exceeded_minutes;
                                            $invoiceLine->save();
                                        } else {
                                            $new_subscription->nbr_minutes_teleconsultation = 0;
                                        }
                                        $new_subscription->save();
                                    }
                                } else {
                                    $offer = Offer::firstWhere('id', $invoiceLine->product_id);
                                    $end_date = Carbon::now()->addMonths($invoiceLine->duration)->subDay();
                                    $new_subscription = new Subscription([
                                        "offer_id" => $invoiceLine->product_id,
                                        "cabinet_id" => $invoice->cabinet_id,
                                        "start_date" => $current_timestamp,
                                        "end_date" => $end_date->timestamp,
                                        "price" => $invoiceLine->price,
                                        "nbr_patients" => 0,
                                        "nbr_users" => 0,
                                        "nbr_sms" => 0,
                                        "storage_size" => 0,
                                        "nbr_minutes_teleconsultation" => 0,
                                        "isActive" => 1,
                                    ]);
                                    $new_subscription->save();
                                }
                                $details = [
                                    'subscription_name' => $offer->name ?? null,
                                    'cabinet_name' => optional($invoice->cabinet)->name ?? null,
                                    'subscription_price' => $invoiceLine->price ?? null,
                                    'coupon_name' => $invoice->discount !== 0 ? $invoice->discount : null,
                                ];
                                SubscriptionPurchaseMailJob::dispatch($details);
                                break;

                            case 'pack':


                                $pack = Pack::find($invoiceLine->product_id);
                                if ($pack->packObject->object == 'TELECONSULTATION') {
                                    $subscriptionPack = new SubscriptionPack([
                                        "cabinet_id" => $invoice->cabinet_id,
                                        "subscription_id" => $subscription->id,
                                        "pack_id" => $pack->id,
                                        "unit" => $pack->unit,
                                        "price" => $invoiceLine->price,
                                        "isActive" => 1,
                                    ]);
                                    $exceeded_minutes = $this->calculateExceededMinutesInTeleconsultation($subscription);

                                    if ($exceeded_minutes > 0) {
                                        $subscriptionPack->pack_limit = $exceeded_minutes;
                                        $subscription->nbr_minutes_teleconsultation = $subscription->nbr_minutes_teleconsultation - $exceeded_minutes;
                                        $subscription->save();

                                        $invoiceLine->description = "minutes_deducted__" . $exceeded_minutes;
                                        $invoiceLine->save();
                                    } else {
                                        $subscriptionPack->pack_limit = 0;
                                    }

                                    $subscriptionPack->save();
                                } elseif ($pack->packObject->object != 'USER') {
                                    $subscriptionPack = new SubscriptionPack([
                                        "cabinet_id" => $invoice->cabinet_id,
                                        "subscription_id" => $subscription->id,
                                        "pack_id" => $pack->id,
                                        "unit" => $pack->unit,
                                        "price" => $invoiceLine->price,
                                        "isActive" => 1,
                                    ]);
                                    $subscriptionPack->save();
                                } else {
                                    $end_date = Carbon::now()->addMonths($invoiceLine->duration)->subDay();

                                    $subscriptionPack = new SubscriptionPack([
                                        "cabinet_id" => $invoice->cabinet_id,
                                        "subscription_id" => $subscription->id,
                                        "pack_id" => $pack->id,
                                        "unit" => $pack->unit,
                                        "start_date" => $current_timestamp,
                                        "end_date" => $end_date->timestamp,
                                        "price" => $invoiceLine->price,
                                        "isActive" => 1,
                                    ]);
                                    $subscriptionPack->save();
                                }
                                $details = [
                                    'pack_name' => $pack->name ?? null,
                                    'cabinet_name' => optional($invoice->cabinet)->name ?? null,
                                    'pack_price' => $invoiceLine->price ?? null,
                                    'coupon_name' => $invoice->discount !== 0 ? $invoice->discount : null,
                                ];
                                PackPurchaseMailJob::dispatch($details);
                                break;
                        }
                    }
                }


                $response = "ACTION=POSTAUTH";
            } else {

                $cmiResponse = CmiResponse::firstWhere('oid', $postData['oid']);

                if ($cmiResponse) {
                    if (isset($postData)) {
                        $cmiResponse->okfail_response = $postData;
                    }
                    $cmiResponse->save();
                }


                if ($retrievedHash == $actualHash && $postData["ProcReturnCode"] == "99") {
                    $cmiResponse = $this->cmiResponseRepository->find($postData['oid']);
                    if ($cmiResponse) {
                        if (isset($postData)) {
                            $cmiResponse->okfail_response = $postData;
                        }
                        if (isset($postData['merchantID'])) {
                            $cmiResponse->merchandID = $postData['merchantID'];
                        }
                        if (isset($postData['Response'])) {
                            $cmiResponse->response = $postData['Response'];
                        }
                        if (isset($postData['ErrMsg'])) {
                            $cmiResponse->err_msg = $postData['ErrMsg'];
                        }
                        if (isset($postData['Response'])) {
                            $cmiResponse->status = $postData['Response'];
                        }
                        $cmiResponse->save();
                    }
                }
                $response = "FAILURE";
            }
        } else {
            $response = "No Data POST";
        }

        echo $response;
    }

    public function calculateExceededMinutesInTeleconsultation($subscription)
    {
        $consumption = $subscription->nbr_minutes_teleconsultation;
        $offer = Offer::find($subscription->offer_id);
        $offer_limit = $offer->nbr_minutes_teleconsultation;
        $pack_limit = 0;
        $subscriptionPacks = SubscriptionPack::where([
            ['isActive', 1],
            ['cabinet_id', $subscription->cabinet_id],
        ])->get();
        foreach ($subscriptionPacks as $subscriptionPack) {
            if ($subscriptionPack->pack->packObject->object == 'TELECONSULTATION') {
                $consumption = $consumption + $subscriptionPack->pack_limit;
                $pack_limit = $pack_limit + $subscriptionPack->pack->pack_limit;
            }
        }

        return $consumption - ($offer_limit + $pack_limit);
    }
}
