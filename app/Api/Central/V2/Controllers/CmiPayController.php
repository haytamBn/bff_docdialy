<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\PatientPackPurchaseMailJob;
use App\Models\Central\CentralPatient;
use App\Models\Central\CentralPatientPack;
use App\Models\Central\CentralPatientPackUsage;
use App\Models\Central\CmiPay;
use App\Models\Central\PatientCmiResponse;
use App\Models\Central\PatientInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Redirect;

/**
 * Class CmiPayController
 * @package App\Api\Central\V2\Controllers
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

    public function okFail(Request $request)
    {
        $postData = $request->all();
        if ($postData) {
            // unset($postData['/8f8c7966-ace2-46d3-95ad-28299df9cdb3/cmi/okfail']);
            unset($postData['/cmi/patient/okfail']);
            unset($postData['/cmi/patient/callback']);
            $actualHash = hashValue($postData);
            $retrievedHash = $postData["HASH"];
            //if ($retrievedHash == $actualHash && $postData["ProcReturnCode"] == "00") {
            if ($postData["ProcReturnCode"] == "00") {
                $cmiResponse = PatientCmiResponse::firstWhere('oid', $postData['oid']);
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
                $cmiResponse = PatientCmiResponse::firstWhere('oid', $postData['oid']);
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
            $appUrl = env('CMI_RES_BASE_URL_PROD');
        }
        if ($response === "success") {
            return Redirect::away('https://' . $appUrl . '/packs/payement/success?ref=' . $postData['oid']);
        } else {
            //return Redirect::away('https://' . $appUrl . '/subscriptions/invoices?_oid=C098DhEu3827djd82347828947du&ref=' . $postData['oid']);
            return Redirect::away('https://' . $appUrl . '/packs/payement/failure?response=' . $response);
        }

    }


    /*
     * Helper functions.
     */


    public function callback(Request $request)
    {
        $postData = $request->all();
        if ($postData) {
            // unset($postData['/cmi/callback']);
            unset($postData['/cmi/patient/okfail']);
            unset($postData['/cmi/patient/callback']);
            $actualHash = hashValue($postData);
            $retrievedHash = $postData["HASH"];

            if ($retrievedHash == $actualHash && $_POST["ProcReturnCode"] == "00") {

                $invoice = PatientInvoice::firstWhere('reference', $postData['oid']);
                $cmiResponse = PatientCmiResponse::firstWhere('oid', $postData['oid']);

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

                            $central_patient = CentralPatient::find($invoice->central_patient_id);
                            $name = $central_patient->first_name . ' ' . $central_patient->last_name;
                            $details = [
                                'pack_name' => $pack->name ?? null,
                                'patient_name' => $name ?? null,
                                'pack_price' => $pack->price ?? null,
                                'coupon_name' => null,
                            ];
                            PatientPackPurchaseMailJob::dispatch($details);
                        }

                    }
                }


                $response = "ACTION=POSTAUTH";
            } else {

                $cmiResponse = PatientCmiResponse::firstWhere('oid', $postData['oid']);

                if ($cmiResponse) {
                    if (isset($postData)) {
                        $cmiResponse->okfail_response = $postData;
                    }
                    $cmiResponse->save();
                }


                if ($retrievedHash == $actualHash && $postData["ProcReturnCode"] == "99") {
                    $cmiResponse = PatientCmiResponse::firstWhere('oid', $postData['oid']);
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

}
