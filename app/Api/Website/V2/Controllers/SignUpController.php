<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\VerificationEmailJob;
use App\Models\Central\CentralPatient;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class SignUpController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Auth Website",
 *     description="API Endpoints of Authentification"
 * )
 */
class SignUpController extends Controller
{


    /**
     *
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('recaptchaMiddleware', ['only' => ['signUp']]);
    }


    public function signUp(Request $request)
    {
        $rules = [
            'email' => 'required|email|unique:central_patients,email',
            'mobile' => 'nullable|unique:central_patients,mobile',
            'first_name' => 'required',
            'last_name' => 'required',
            'cin' => 'min:5',
            'gender' => 'required|in:male,female',
            'city_id' => 'required',
            'password' => 'required',
            'agree' => 'accepted',
            'notification_method' => 'required|in:email,sms'
        ];
        if ($request->has('birth_date')) {
            $rules['birth_date'] = 'nullable|date|date_format:Y-m-d';
        }
        $data = $request->all();
        $data['email'] = strtolower($request->email);
        $v = Validator::make($data, $rules);

        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withMessage("error_validation")->withData($v->errors()->messages())->build();
        }
        $patient = new CentralPatient($data);
        $patient->email_verification_token = sprintf('%06d', random_int(0, 999999));
        if (!$patient->save()) {
            return ResponseBuilder::error(500);
        }

        if ($request->has('notification_method') && $request->filled('notification_method') && $request->notification_method === 'sms') {
            $phone = validatingMoroccoPhoneNumber($patient->mobile);
            if ($phone) {
                $tenantId = tenant('id');
                $message = __('notification.verifyEmail_message', [], $request->lang) . $patient->email_verification_token;
                try {
                    bulkSMSService($phone, $message);
                } catch (GuzzleException $e) {
                    return ResponseBuilder::asSuccess(200)->withData($patient->toArray())->withMessage('sms_not_sent')->build();
                }
                try {
                    Log::channel('bulksms')->info('tenant :' . $tenantId . ' - message sent to ' . $phone . ' - message  : ' . $message);
                } catch (Exception $e) {

                }
            }
        } else {
            VerificationEmailJob::dispatch($patient->email, $request->lang, $patient);
        }
        return ResponseBuilder::success([]);
    }

}
