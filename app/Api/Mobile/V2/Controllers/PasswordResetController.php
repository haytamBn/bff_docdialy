<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralPatient;
use App\Models\Central\PatientPasswordReset;
use App\Notifications\PasswordResetSuccess;
use App\Notifications\ResetPasswordMobilePatientNotification;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;


class PasswordResetController extends Controller
{
    /**
     * @OA\Post(
     *   path="/api/mobile/auth/recovery",
     *   summary="Forgot password",
     *   description="To recover your credentials",
     *   tags={"MOBILE"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Forgot Password object",
     *         @OA\JsonContent(ref="#/components/schemas/ForgotPasswordRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/ForgotPasswordResponse"),
     *   ),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=404, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @param  Request  $request
     * @return Response
     */
    public function sendResetEmail(Request $request): Response
    {
        $lang = $request->header('lang', "fr");

        $rules = [
            'email' => 'required|email',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $central_patient = CentralPatient::where('email', strtolower($request->email))->first();
        if (!$central_patient) {
            return ResponseBuilder::asError(404)->withMessage('invalid_user')->build();
        }

        if (!$central_patient->email_verified) {
            return ResponseBuilder::asError(403)->withMessage('email_not_verified')->build();
        }

        $password_reset = PatientPasswordReset::where('email', $central_patient->email)->first();
        if ($password_reset) {
            $password_reset->delete();
        }

        $env = App::environment(['local', 'dev']);

        $password_reset = new PatientPasswordReset();
        $password_reset->email = $central_patient->email;
        $password_reset->token = $env ? '000000' : sprintf('%06d', random_int(0, 999999));
        if ($password_reset->save()) {
            $central_patient->notify(
                new ResetPasswordMobilePatientNotification($password_reset->token, $lang)
            );
        }

        return ResponseBuilder::asSuccess()->withMessage('weـhaveـemailedـyourـpasswordـresetـlink')->withData([
            'status' => 'ok'
        ])->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/mobile/auth/reset",
     *   summary="Reset password",
     *   description="To recover your credentials",
     *   tags={"MOBILE"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Forgot Password  object",
     *         @OA\JsonContent(ref="#/components/schemas/ResetPasswordRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/ForgotPasswordResponse"),
     *   ),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=500, description="Invalid Token"),
     * )
     *
     * @param  Request  $request
     * @return Response
     */
    public function resetPassword(Request $request): Response
    {
        $lang = $request->header('lang', "fr");

        $rules = [
            'email' => 'required|email',
            'password' => 'required|string|confirmed',
            'token' => 'required|string'
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $password_reset = $this->find($request->token, $request->email);
        if (!$password_reset) {
            return ResponseBuilder::asError(404)->withMessage('this_password_reset_token_is_invalid')->build();
        }
        $user = CentralPatient::where('email', $request->email)->first();
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('invalid_request')->build();
        }

        $user->password = $request->password;
        $user->save();
        $password_reset->delete();
        $user->notify(new PasswordResetSuccess(false, $lang));

        return ResponseBuilder::asSuccess()->withMessage('password_changed')->withData([
            'status' => 'ok'
        ])->build();
    }

    /**
     * Find token password reset
     * @param  [string] $token
     */
    public function find($token, string $email)
    {
        $password_reset = PatientPasswordReset::where('token', $token)
            ->where('email', $email)
            ->first();
        if (!$password_reset) {
            return false;
        }

        if (Carbon::parse($password_reset->updated_at)->addMinutes(720)->isPast()) {
            $password_reset->delete();
            return false;
        }
        return $password_reset;
    }

    /**
     *
     * @OA\Post(
     *   path="/api/mobile/auth/check-token",
     *   summary="Reset password",
     *   description="To verify reset password token",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=500, description="Invalid Token"),
     * )
     *
     *
     * @return Response
     */
    public function checkToken(Request $request): Response
    {
        $rules = [
            'email' => 'required|email',
            'token' => 'required|string',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $verify_token = $this->find($request->token, $request->email);
        if ($verify_token) {
            return ResponseBuilder::asSuccess()->withMessage('token_verified')->withData([
                'status' => 'ok'
            ])->build();
        }
        return ResponseBuilder::asError(404)->withMessage('this_password_reset_token_is_invalid')->build();
    }

    /**
     * @OA\Post(
     *   path="/api/mobile/auth/forgot",
     *   summary="check user existing by email",
     *   description="check user existing by email",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/ForgotPasswordResponse"),
     *   ),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *)
     *
     * @return JsonResponse
     */
    public function checkUser(Request $request): Response
    {
        $rules = [
            'email' => 'required|email',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user = CentralPatient::where('email', '=', $request->get('email'))->first();
        if (!$user) {
            return ResponseBuilder::error(403);
        }

        return ResponseBuilder::success([
            'status' => 'ok',
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'mobile' => $user->mobile,
            'email' => $user->email,
        ]);
    }
}