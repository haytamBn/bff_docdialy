<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\BookingActivity;
use App\Models\Central\Country;
use App\Models\Central\OtpVerification;
use App\Models\Central\Speciality;
use App\Models\Central\SpokenLanguage;
use App\Models\Central\StaticSetting;
use App\Models\Central\UsefulResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class UtilityController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('mobile.guard', ['only' => ['verifyOtpAndUpdate', 'resendOtp', 'bookingVisiting']]);
    }

    /**
     * get countries
     * @return Response
     *
     * @OA\Post(
     *   path="/api/mobile/countries",
     *   summary="Get countries",
     *   description="list of countries with cities",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     */
    public function getCountries(Request $request): Response
    {
        $lang = $request->header('lang', "fr");
        $country = Country::where('name', 'ma')
            ->where('active', 1)->with('cities')->first();

        if (!$country) {
            return ResponseBuilder::success([]);
        }
        return ResponseBuilder::success([$country->mobileToArray($lang)]);

        /*
        $countries = Country::where('active', 1)->with('cities')->get();

        $data = [];
        foreach ($countries as $key => $country) {
            $data[$key] = $country->mobileToArray($lang);
        }
        */
        return ResponseBuilder::success($data);
    }

    /**
     * get countries
     * @return Response
     *
     * @OA\Post(
     *   path="/api/mobile/spoken-languages",
     *   summary="Get spoken languages",
     *   description="list of spoken languages",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     */
    public function getSpokenLanguages(Request $request): Response
    {
        $spoken_language = SpokenLanguage::query()
            ->get();
        return ResponseBuilder::success($spoken_language->toArray());
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/specialities",
     *   summary="Get a list of all specialities",
     *   tags={"MOBILE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param  Request  $request
     */
    public function listSpecialities(Request $request): Response
    {
        $lang = $request->header('lang', 'fr');
        $offset = $request->query('offset', 15);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'name_' . $lang ?? 'name_fr');
        $order = $request->query('order', 'asc');
        $all = $request->query('all', false);

        $specialities = Speciality::orderBy($order_by, $order);

        if (!$all) {
            $specialities->whereNotNull('path');
        }

        if ($request->filled('keyword')) {
            $specialities->where(DB::raw("CONCAT(name_fr, ' ', name_en, ' ', name_ar)"), 'ILIKE',
                "%{$request->keyword}%");
        }

        $listSpecialities = [];
        $specialities = $specialities->paginate($offset, ['*'], 'page', $page);
        foreach ($specialities as $key => $speciality) {
            $listSpecialities[$key] = $speciality->mobileToArray($lang);
        }
        return response()->json($listSpecialities);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/documents/download",
     *   summary="download image",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function downloadDocument(Request $request): Response
    {
        $rules = [
            'file_path' => 'required|string',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $file_path = $request->query('file_path');
        if (Storage::exists($file_path)) {
            $temp_url = Storage::temporaryUrl((string) $file_path, now()->addSeconds(3600));

            return ResponseBuilder::success(['path' => $temp_url]);
        }

        return ResponseBuilder::asError(404)->withMessage('file_not_found')->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/static-settings",
     *   summary="Get static-settings",
     *   tags={"MOBILE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param  Request  $request
     */
    public function getStaticSettings(Request $request): Response
    {
        return response()->json(StaticSetting::select(['key', 'value'])->get()->toArray());
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/otp/verify/{token}",
     *   summary="verify otp",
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
    public function verifyOtpAndUpdate($token = null): Response
    {
        $user = auth('mobile-api')->user();

        if ($token === null) {
            return ResponseBuilder::asError(422)->withMessage("invalid_otp")->build();
        }

        $otp = OtpVerification::where('central_patient_id', $user->id)
            ->where('otp', $token)
            ->where('is_verified', false)
            ->where('expires_at', '>', now())
            ->first();

        if (!$otp) {
            return ResponseBuilder::asError(404)->withMessage('invalid_or_expired_otp')->build();
        }

        $otp_type = $otp->type;
        $otp_updated_value = $otp->updated_value;

        if ($otp_type === 'email') {
            $user->update(['email' => $otp_updated_value]);
        } elseif ($otp_type === 'mobile') {
            $user->update(['mobile' => $otp_updated_value]);
        } elseif ($otp_type === 'password') {
            $rawAttributes['password'] = $otp_updated_value;
            $user->setRawAttributes($rawAttributes);
            $user->save();
        }

        $otp->update(['is_verified' => true]);

        return ResponseBuilder::asSuccess(200)
            ->withMessage('update_successful')
            ->build();
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/otp/resend",
     *   summary="resend otp",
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
    public function resendOtp(Request $request): Response
    {
        $rules = [
            'type' => 'required|string|in:email,mobile,password'
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user = auth('mobile-api')->user();
        $mobile = $user->mobile ?? null;

        $env = App::environment(['local', 'dev']);
        $otp = $env ? '000000' : sprintf('%06d', random_int(0, 999999));
        $expires_at = now()->addMinutes(10);
        OtpVerification::updateOrCreate(
            [
                'central_patient_id' => $user->id,
                'type' => $request->type,
            ],
            [
                'otp' => $otp,
                'expires_at' => $expires_at,
                'is_verified' => false,
                'updated_at' => now(),
            ]
        );
        if ($request->type && $mobile && $otp && !$env) {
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
     *
     * @OA\Get(
     *   path="/api/mobile/useful_resources",
     *   tags={"MOBILE"},
     *   summary="Get useful_ressources",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getUsefulResources(Request $request)
    {
        $lang = $request->header('lang', 'fr');
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'order');
        $order = $request->query('order', 'asc');
        $type = $request->query('type', 'emergency');
        $keyword = $request->query('keyword');
        $useful_resources = UsefulResource::where('type', $type)->orderBy($order_by, $order);
        if ($keyword) {
            $useful_resources->where(DB::raw("CONCAT(label_fr, ' ', label_en, ' ', label_ar)"), 'ILIKE',
                "%{$keyword}%");
        }
        $useful_resources = $useful_resources->paginate($offset);

        $data = [
            'data' => $useful_resources
                ->map(function ($item) use ($lang) {
                    return $item->toArray($lang);
                })
                ->values(),
            'order_by' => $order_by,
            'order' => $order,
        ];

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/mobile/booking-activities",
     *   summary="Add booking activity",
     *   tags={"MOBILE"},
     *
     *  @OA\RequestBody(
     *         required=true,
     *         description="booking activity object",
     *         @OA\JsonContent(ref="#/components/schemas/BookingActivityRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function bookingVisiting(Request $request)
    {
        $patient = auth('mobile-api')->user();

        $rules = [
            'central_doctor_id' => 'nullable|exists:central_doctors,id',
            'parameter' => 'required|string|in:VISIT_LANDING_PAGE,VISIT_DOCTOR_PAGE,CLICK_PHONE_BUTTON',
            'value' => 'nullable|string',
            'ip_address' => 'nullable|ip',
            'location_country' => 'nullable|string',
            'location_city' => 'nullable|string',
            'ip_address_data' => 'nullable|json',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $request['central_patient_id'] = $patient->id ?? null;

        $bookingActivityExists = BookingActivity::where('parameter', $request->parameter)->where('ip_address',
            $request->ip_address)
            ->where('central_doctor_id', $request->central_doctor_id)->where('central_patient_id',
                $request->central_patient_id);

        if (!$bookingActivityExists->exists()) {
            $booking_activity = new BookingActivity();
            $booking_activity->central_doctor_id = $request->central_doctor_id;
            $booking_activity->central_patient_id = $request->central_patient_id;
            $booking_activity->parameter = $request->parameter;
            $booking_activity->value = $request->value;
            $booking_activity->ip_address = $request->ip_address;
            $booking_activity->location_country = $request->location_country;
            $booking_activity->location_city = $request->location_city;
            $booking_activity->ip_address_data = $request->ip_address_data;
            $booking_activity->source = 'mobile';

            if ($booking_activity->save()) {
                $data = $booking_activity->toArray();
                return ResponseBuilder::success($data);
            }
        }

        return ResponseBuilder::success();
    }
}
