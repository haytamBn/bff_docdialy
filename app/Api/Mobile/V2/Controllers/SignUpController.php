<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\VerificationEmailJob;
use App\Models\Central\CentralPatient;
use Carbon\Carbon;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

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

    public function signUp(Request $request): Response
    {
        $rules = [
            'email' => 'required|email|unique:central_patients,email',
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'mobile' => 'required|unique:central_patients,mobile',
            'gender' => 'required|in:male,female',
            'city_id' => 'required|integer',
            'password' => 'required|string|confirmed',
            'agree' => 'accepted',
            'birth_date' => 'nullable|date|date_format:Y-m-d',
        ];

        $data = $request->all();
        $data['email'] = strtolower($request->email);
        $v = Validator::make($data, $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withMessage("error_validation")->withData($v->errors()->messages())->build();
        }

        $env = App::environment(['local', 'dev']);

        $patient = new CentralPatient($data);
        $patient->email_verification_token = $env ? '000000' : sprintf('%06d', random_int(0, 999999));
        if (!$patient->save()) {
            return ResponseBuilder::error(500);
        }

        VerificationEmailJob::dispatch($patient->email, $request->lang ?? 'fr', $patient);

        if (!$env) {
            $phone = validatingMoroccoPhoneNumber($patient->mobile);
            if ($phone) {
                $tenantId = tenant('id');
                $message = __('notification.verifyEmail_message', [],
                        $request->lang) . $patient->email_verification_token;
                try {
                    bulkSMSService($phone, $message);
                    Log::channel('bulksms')->info('tenant :' . $tenantId . ' - message sent to ' . $phone . ' - message  : ' . $message);
                } catch (GuzzleException $e) {
                    Log::channel('bulksms')->critical('tenant :' . $tenantId . ' - message not sent to ' . $phone . ' - message  : ' . $message);
                    return ResponseBuilder::asSuccess(200)->withData($patient->toArray())->withMessage('sms_not_sent')->build();
                }
            }
        }

        return ResponseBuilder::success([]);
    }

    public function verifyToken(Request $request, $token = null): Response
    {
        $rules = [
            'email' => 'required|email|exists:central_patients,email',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($token === null) {
            return ResponseBuilder::asError(422)->withMessage("invalid_login_attempt")->build();
        }

        $patient = CentralPatient::where('email_verification_token', $token)->where('email', $request->email)->first();

        if ($patient === null) {
            return ResponseBuilder::asError(422)->withMessage("invalid_login_attempt")->build();
        }

        $patient->update([
            'email_verified' => 1,
            'email_verified_at' => Carbon::now(),
            'email_verification_token' => ''
        ]);

        return ResponseBuilder::success([]);
    }

    public function resendToken(Request $request): Response
    {
        $rules = [
            'email' => 'required|email|exists:central_patients,email',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $patient = CentralPatient::where('email', $request->email)->where('email_verified', false)->first();
        if ($patient === null) {
            return ResponseBuilder::asError(422)->withMessage("invalid_email")->build();
        }

        $env = App::environment(['local', 'dev']);
        $patient->email_verification_token = $env ? '000000' : sprintf('%06d', random_int(0, 999999));
        $patient->save();

        VerificationEmailJob::dispatch($patient->email, $request->lang ?? 'fr', $patient);

        if (!$env) {
            $phone = validatingMoroccoPhoneNumber($patient->mobile);
            if ($phone) {
                $tenantId = tenant('id');
                $message = __('notification.verifyEmail_message', [],
                        $request->lang) . $patient->email_verification_token;
                try {
                    bulkSMSService($phone, $message);
                    Log::channel('bulksms')->info('tenant :' . $tenantId . ' - message sent to ' . $phone . ' - message  : ' . $message);
                } catch (GuzzleException $e) {
                    Log::channel('bulksms')->critical('tenant :' . $tenantId . ' - message not sent to ' . $phone . ' - message  : ' . $message);
                    return ResponseBuilder::asSuccess(200)->withData($patient->toArray())->withMessage('sms_not_sent')->build();
                }
            }
        }

        return ResponseBuilder::success(['email' => $patient->email ?? null]);
    }

}
