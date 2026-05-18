<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\PatientPackPurchaseMailJob;
use App\Models\Central\CentralPatientPack;
use App\Models\Central\CentralPatientPackUsage;
use App\Models\Central\CmiPay;
use App\Models\Central\PatientCmiResponse;
use App\Models\Central\PatientInvoice;
use App\Models\Central\PatientInvoiceLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class PackController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('mobile.guard');
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/packs",
     *   summary="Get packs ",
     *   tags={"MOBILE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getPacks(Request $request): Response
    {
        $packs = CentralPatientPack::query()
            ->where('is_active', 1)
            ->where('is_customized', 0)
            ->get();
        $data = [];
        foreach ($packs as $pack) {
            $data[] = $pack->mobileToArray();
        }
        return ResponseBuilder::success($data);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/usage/storage",
     *   summary="Get storage usage ",
     *   tags={"MOBILE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getStorageUsage(Request $request): Response
    {
        $central_patient = auth('mobile-api')->user();

        $default_limit = config('packs.default_patient_storage.limit', 0.098);
        $pack_limit = $default_limit;
        $consumption = $central_patient->storage_size;


        $central_pack_usages = $central_patient->packUsages()
            ->with(['centralPatientPack.packObject'])
            ->where('is_active', true)
            ->get();


        foreach ($central_pack_usages as $usage) {
            $pack = $usage->centralPatientPack;
            if ($pack && $pack->packObject && $pack->packObject->object === 'STORAGE') {
                $consumption += $usage->pack_limit;
                $pack_limit += $pack->pack_limit;
            }
        }

        $data = [
            'total' => $pack_limit,
            'consumption_gb' => isa_convert_bytes_to_specified_v2($consumption, 'G', 10),
            'consumption_k' => (float) $consumption,
            'documents_count' => $central_patient->documents() ? $central_patient->documents()->where('type',
                'medical_document')->count() : 0
        ];
        return ResponseBuilder::success($data);
    }

    function unsetData($data)
    {
        unset($data['gatewayurl'], $data['secretKey']);
        return $data;
    }

    public function payPack($id, Request $request)
    {
        $central_patient = auth('mobile-api')->user();
        $invoice = new PatientInvoice();
        $invoice->central_patient_id = $central_patient->id;
        $invoice->reference = date("Ymd") . '-' . $central_patient->id . '-' . date("His");
        $invoice->save();
        $mail_data = [];
        $pack = CentralPatientPack::find($id);
        $invoiceLine = new PatientInvoiceLine();
        $invoiceLine->patient_invoice_id = $invoice->id;
        $invoiceLine->pack_id = $pack->id;
        $invoiceLine->price = $pack->price;
        $invoiceLine->save();
        $mail_data[] = ['pack_name' => $pack->name, 'pack_price' => $pack->price];
        $total = $invoiceLine->price;
        $invoice->subtotal = $total;
        $invoice->total_tax = 0;
        $invoice->discount = 0;
        $invoice->total = $invoice->subtotal + $invoice->total_tax - $invoice->discount;
        $invoice->save();

        //Step CMI
        if (App::environment('local')) {
            $appUrl = env('CMI_RES_BASE_URL');
        } else {
            $appUrl = env('CMI_RES_BASE_URL_PROD');
        }
        if ($invoice && $invoice->total > 0) {
            $params = new CmiPay();
            $urlOKFAIL = 'https://' . $appUrl . '/api/cmi/patient/okfail';
            $urlCALLBACK = 'https://' . $appUrl . '/api/cmi/patient/callback';
            $okUrl = $urlOKFAIL;
            $failUrl = $urlOKFAIL;
            $callbackUrl = $urlCALLBACK;
            $rnd = microtime();
            $params->clientid = env('CMI_CLIENT_ID');
            $params->gatewayurl = env('CMI_BASE_URL');
            $params->amount = $invoice->total;
            $params->okUrl = $okUrl;
            $params->failUrl = $failUrl;
            $params->TranType = 'PreAuth';
            $params->callbackUrl = $callbackUrl;
            $params->shopurl = "";
            $params->currency = "504";
            $params->rnd = $rnd;
            $params->storetype = '3D_PAY_HOSTING';
            $params->hashAlgorithm = 'ver3';
            $params->lang = 'fr';
            $params->refreshtime = '5';
            $name = $central_patient->first_name . ' ' . $central_patient->last_name;
            $params->BillToName = $name;
            $params->BillToCompany = $name;
            $params->BillToStreet1 = $central_patient->address;
            $params->BillToCity = optional($central_patient->city)->name;
            $params->BillToStateProv = "";
            $params->BillToPostalCode = "";
            $params->BillToCountry = optional($central_patient->city)->country->name ?? null;
            $params->email = $central_patient->email;
            $params->tel = $central_patient->mobile;
            $params->encoding = 'UTF-8';
            $params->oid = $invoice->reference;

            $data = $params->toArray();
            $hash = hashValue($data);
            $data['HASH'] = $hash;
            $data = unsetData($data);

            $cmiResponse = PatientCmiResponse::firstWhere('oid', $invoice->reference);
            if (!$cmiResponse) {
                $newCmiResponse = new PatientCmiResponse();
                $newCmiResponse->oid = $invoice->reference;
                $newCmiResponse->central_patient_id = $central_patient->id;
                $newCmiResponse->amount = $invoice->total;
                $newCmiResponse->save();
            }

            $data = [
                'data' => $data,
                'invoice' => $invoice->toArray(),
                'url' => $params->gatewayurl,
                'patient' => $central_patient->toArray(),
                'total' => number_format($invoice->total, 2, ',', ' '),

            ];
            return ResponseBuilder::asSuccess()->withData($data)->build();
        } else {
            // Assign Offer and packs to the cabinet
            // update invoice as paid
            // return invoice reference
            $this->assignPackToCentralPatient($invoice);
            foreach ($mail_data as $mail) {
                $details = [
                    'pack_name' => $mail['pack_name'] ?? null,
                    'patient_name' => $name ?? null,
                    'pack_price' => $mail['pack_price'] ?? null,
                    'coupon_name' => $coupon->code ?? null,
                ];
                PatientPackPurchaseMailJob::dispatch($details);
            }
            return ResponseBuilder::asSuccess()->withData($this->toArray($invoice))->build();
        }
    }

    public function assignPackToCentralPatient($invoice)
    {
        $invoice->status = 'paid';
        if ($invoice->save()) {
            foreach ($invoice->invoiceLines as $invoiceLine) {
                $pack = CentralPatientPack::find($invoiceLine->pack_id);
                if ($pack->packObject->object === 'STORAGE') {
                    $central_patient_pack_usage = new CentralPatientPackUsage([
                        "central_patient_id" => $invoice->central_patient_id,
                        "central_patient_pack_id" => $pack->id,
                        "unit" => $pack->unit,
                        "price" => $invoiceLine->price

                    ]);
                    $central_patient_pack_usage->save();
                }

            }
        }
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


}
