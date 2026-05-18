<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\SuggestDoctorMailJob;
use App\Models\Central\CentralPatientDocument;
use App\Models\Central\DoctorRecommendation;
use App\Models\Central\OtpVerification;
use App\Services\CentralPatientDocument\Create as CreateDocument;
use App\Services\CentralPatientDocument\Destroy as DestroyDocument;
use Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class ProfilePatientController extends Controller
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
     * @OA\Get (
     *   path="/api/mobile/profile/avatar",
     *   summary="get profile avatar",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return Response
     */
    public function getAvatar(): Response
    {
        $user = auth('mobile-api')->user();
        $user_document = CentralPatientDocument::where('central_patient_id', $user->id)->where('type',
            'avatar')->first();

        return ResponseBuilder::asSuccess()->withData([
            'avatar_url' => $user_document && $user_document->public_url ? $user_document->getDownloadUrl(3600) : null,
            'first_name' => $user->first_name ?? null,
            'last_name' => $user->last_name ?? null,
            'gender' => $user->gender ?? "male",
        ])->build();
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/profile/avatar",
     *   summary="update avatar",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @return Response
     */
    public function updateAvatar(Request $request): Response
    {
        $rules = [
            'file' => 'required|mimes:png,jpeg,jpg',
            'file_name' => 'required_with:file|string',
            'size' => 'required_with:file|numeric|max:104857600', //100mb
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $user_id = auth('mobile-api')->id();

        $user_document = CentralPatientDocument::where('central_patient_id', $user_id)
            ->where('type', 'avatar')
            ->first();

        if ($user_document) {
            $document_delete = new DestroyDocument($user_document->id,
                $user_document->path . '/' . $user_document->name, $request);
            $result = $document_delete->execute();
            if (!$result['success']) {
                return ResponseBuilder::asError(500)->withMessage($result)->build();
            }
        }

        $document_creator = new CreateDocument($user_id, $request);
        $result = $document_creator->execute();

        if ($result['success']) {
            return ResponseBuilder::asSuccess(200)->withData($result['data']['document']->toArray())->build();
        }
        return ResponseBuilder::asError(500)->withMessage($result)->build();
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/profile",
     *   summary="update central patient informations",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @return Response
     */
    public function updateCentralPatientInfos(Request $request): Response
    {
        $user = auth('mobile-api')->user();
        $rules = [
            'city_id' => 'integer|exists:cities,id',
            'gender' => 'in:male,female',
            'birth_date' => 'date_format:Y-m-d',
            'first_name' => 'string',
            'last_name' => 'string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user->update($request->only(['first_name', 'last_name', 'gender', 'birth_date', 'city_id']));
        return ResponseBuilder::asSuccess(200)->withMessage('updated_successfully')->withData($user->load([
            'city.country', 'blacklist'
        ])->mobileToArray())->build();
    }

    /**
     * @OA\Get (
     *   path="/api/mobile/profile",
     *   summary="get profile details",
     *   tags={"Website"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return Response
     */
    public function getCentralPatientInfos(Request $request): Response
    {
        $lang = $request->header('lang', "ar");

        $user = auth('mobile-api')->user();
        return ResponseBuilder::asSuccess()->withData($user->load([
            'city.country', 'blacklist'
        ])->mobileToArray($lang))->build();
    }

    /**
     * @OA\Put (
     *   path="/api/mobile/profile/credentials",
     *   summary="update central patient informations",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @return Response
     */
    public function updateCentralPatientCredentials(Request $request): Response
    {
        $user = auth('mobile-api')->user();
        $rules = [
            'email' => 'email|unique:central_patients,email,' . $user->id,
            'mobile' => 'string|unique:central_patients,mobile,' . $user->id,
            'password' => 'string|confirmed',
            'old_password' => 'required_with:password|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $env = App::environment(['local', 'dev']);
        $otp = $env ? '000000' : sprintf('%06d', random_int(0, 999999));
        $expires_at = now()->addMinutes(10);
        $mobile = $user->mobile ?? null;

        $type = null;
        $updated_value = null;

        if ($request->filled('email')) {
            $type = 'email';
            $updated_value = $request->email;
        }

        if ($request->filled('mobile')) {
            $type = 'mobile';
            $updated_value = $request->mobile;
        }

        if ($request->filled('password')) {
            if (!Hash::check($request->input('old_password'), $user->password)) {
                return ResponseBuilder::error(422, [], ['old_password' => ['old_password_incorrect.']]);
            }

            $type = 'password';
            $updated_value = Hash::make($request->password);
        }

        OtpVerification::updateOrCreate(
            [
                'central_patient_id' => $user->id,
                'type' => $type,
            ],
            [
                'otp' => $otp,
                'updated_value' => $updated_value,
                'expires_at' => $expires_at,
                'is_verified' => false,
                'updated_at' => now(),
            ]
        );

        if ($type && $updated_value && $mobile && !$env) {
            $phone = validatingMoroccoPhoneNumber($mobile);
            if (bulkSMSService($phone, $otp)) {
                Log::channel('bulksms')->info('message sent to ' . $phone . ' - message otp : ' . $otp);
                return ResponseBuilder::asSuccess(200)->withMessage('otp_sent_successfully')->build();
            } else {
                Log::channel('bulksms')->critical('message not sent to ' . $phone . ' - message  : ' . $otp);
                return ResponseBuilder::asError(500)->withMessage('otp_was_not_sent_successfully')->build();
            }
        }

        return ResponseBuilder::success([]);
    }

    /**
     * send suggest Doctor
     * @param  Request  $request
     * @return Response
     *
     * @OA\Post(
     *   path="/api/mobile/suggest/doctor",
     *   summary="send suggest Doctor",
     *   tags={"MOBILE"},
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="mobile", type="string"),
     *                  @OA\Property(property="country", type="string"),
     *                  @OA\Property(property="city", type="string"),
     *                  @OA\Property(property="speciality", type="string"),
     *             )
     *         )
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     */
    public function suggestDoctor(Request $request): Response
    {
        $rules = [
            'first_name' => 'required|string|min:3',
            'last_name' => 'required|string|min:3',
            'email' => 'nullable|email',
            'mobile' => 'required',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'speciality_id' => 'nullable|exists:specialities,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $patient = auth('mobile-api')->user();

        $recommended_doctor = new DoctorRecommendation();
        $recommended_doctor->central_patient_id = $patient->id;
        $recommended_doctor->first_name = $request->first_name;
        $recommended_doctor->last_name = $request->last_name;
        $recommended_doctor->email = $request->email;
        $recommended_doctor->country_id = $request->country_id;
        $recommended_doctor->city_id = $request->city_id;
        $recommended_doctor->speciality_id = $request->speciality_id;
        $recommended_doctor->mobile = $request->mobile;
        $recommended_doctor->source = 'mobile';
        $recommended_doctor->save();

        SuggestDoctorMailJob::dispatch($recommended_doctor);
        return ResponseBuilder::success();
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/profile/device-language",
     *   summary="update central patient device language",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @return Response
     */
    public function updateCentralPatientDeviceLanguage(Request $request): Response
    {
        $user = auth('mobile-api')->user();
        $rules = [
            'device_language' => 'required|string|in:fr,en,ar,dr',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user->update(['device_language' => $request->input('device_language')]);
        return ResponseBuilder::asSuccess(200)->withMessage('updated_successfully')->withData($user->load([
            'city.country', 'blacklist'
        ])->mobileToArray())->build();
    }

}
