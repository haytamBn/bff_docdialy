<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralPatientMobileAppVersion;
use App\Models\Central\DeviceId;
use App\Models\Central\MobileAppVersion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class CentralPatientMobileAppVersionController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('mobile.guard', ['except' => ['latestAppVersion', 'storeDeviceId']]);
    }

    /**
     * Get the authenticated User
     * @OA\Get(
     *   path="/api/mobile/app-version/latest/{os_type}",
     *   summary="latest system version",
     *   description="to get latest system version",
     *   tags={"MOBILE"},
     *   @OA\Parameter(
     *          name="os_type",
     *          in="path",
     *          required=true,
     *          description="os type"
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function latestAppVersion(Request $request, string $os_type): Response
    {
        if (!in_array($os_type, ['ios', 'android', 'windows', 'other'])) {
            return ResponseBuilder::asError(422)->withMessage('os_type_not_correct')->build();
        }

        $latest_version = MobileAppVersion::where('os_type', $os_type)
            ->orderByRaw("(string_to_array(version, '.'))[1]::int DESC")
            ->orderByRaw("(string_to_array(version, '.'))[2]::int DESC")
            ->orderByRaw("(string_to_array(version, '.'))[3]::int DESC")
            ->first();

        if (!$latest_version) {
            return ResponseBuilder::asError(404)->withMessage('app_version_not_found')->build();
        }

        return ResponseBuilder::success($latest_version->mobileToArray());
    }

    /**
     * @OA\Post(
     *   path="/api/mobile/device-id",
     *   summary="store device id",
     *   description="store device id",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function storeDeviceId(Request $request): Response
    {
        $rules = [
            'mobile_type' => 'required|string|in:ios,android,windows,other',
            'device_id' => 'required|string'
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $mobile_app_version = DeviceId::updateOrCreate(
            ['device_id' => $request->device_id],
            [
                'mobile_type' => $request->mobile_type,
            ]
        );

        return ResponseBuilder::success($mobile_app_version->mobileToArray());
    }

    /**
     * @OA\Post(
     *   path="/api/mobile/app-version",
     *   summary="store device info and fcm token",
     *   description="store device info and fcm token",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function store(Request $request): Response
    {
        $rules = [
            'mobile_app_version' => 'required|regex:/^\d+\.\d+\.\d+$/',
            'device_id' => 'required|string',
            'fcm_token' => 'required|string'
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user = auth('mobile-api')->user();

        $device_id = DeviceId::where('device_id', $request->device_id)
            ->first();
        if (!$device_id) {
            return ResponseBuilder::asError(404)->withMessage('device_id_not_found')->build();
        }

        $app_version = MobileAppVersion::where('os_type', $device_id->mobile_type)
            ->where('version', $request->mobile_app_version)
            ->first();
        if (!$app_version) {
            return ResponseBuilder::asError(404)->withMessage('app_version_not_found')->build();
        }

        $mobile_app_version = CentralPatientMobileAppVersion::updateOrCreate(
            ['central_patient_id' => $user->id],
            [
                'device_id' => $device_id->id,
                'mobile_app_version_id' => $app_version->id
            ]
        );
        $mobile_app_version->touch();

        if ($user->fcm_token !== $request->fcm_token) {
            $user->fcm_token = $request->fcm_token;
            $user->fcm_token_updated_at = Carbon::now();
            $user->save();
        }

        return ResponseBuilder::success($mobile_app_version->mobileToArray());
    }
}
