<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralPatient;
use App\Models\Central\PatientPasswordReset;
use App\Notifications\PasswordResetSuccess;
use App\Notifications\ResetPasswordPatientNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;


class PasswordResetController extends Controller
{
    /**
     * @OA\Post(
     *   path="/api/website/auth/recovery",
     *   summary="Forgot password",
     *   description="To recover your credentials",
     *   tags={"Website"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Forgot Password  object",
     *         @OA\JsonContent(ref="#/components/schemas/ForgotPasswordRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/ForgotPasswordResponse"),
     *   ),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=404, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @param  Request  $request
     * @return Response
     */
    public function create(Request $request)
    {
        $rules = [
            'email' => 'required|email',
            'locale' => 'required'
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $centralPatient = CentralPatient::where('email', strtolower($request->email))->first();
        if (!$centralPatient) {
            return ResponseBuilder::asError(404)->withMessage('invalid_request')->build();
        }

        $passwordReset = PatientPasswordReset::where('email', $centralPatient->email)->first();
        if ($passwordReset) {
            $passwordReset->delete();
        }
        $passwordReset = new PatientPasswordReset();
        $passwordReset->email = $centralPatient->email;
        $passwordReset->token = Str::random(60);
        $passwordReset->save();
        if ($passwordReset) {
            $centralPatient->notify(
                new ResetPasswordPatientNotification($passwordReset->token, $request->locale)
            );
        }

        return ResponseBuilder::asSuccess()->withMessage('weـhaveـemailedـyourـpasswordـresetـlink')->withData([
            'status' => 'ok'
        ])->build();

    }

    /**
     *
     * @OA\Post(
     *   path="/api/webiste/auth/reset",
     *   summary="Reset password",
     *   description="To recover your credentials",
     *   tags={"Website"},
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
     *
     *
     * )
     *
     * @param  Request  $request
     * @return Response
     */
    public function reset(Request $request)
    {
        $lang = $request->header('lang', "fr");

        $rules = [
            'password' => 'required|string|confirmed',
            'token' => 'required|string'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $passwordReset = $this->find($request->token);
        if (!$passwordReset) {
            return ResponseBuilder::asError(404)->withMessage('this_password_reset_token_is_invalid')->build();
        }
        $user = CentralPatient::where('email', $passwordReset->email)->first();
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('invalid_request')->build();
        }

        $user->password = $request->password;
        $user->save();
        $passwordReset->delete();
        $user->notify(new PasswordResetSuccess(false, $lang));


        return ResponseBuilder::asSuccess()->withMessage('password_changed')->withData([
            'status' => 'ok'
        ])->build();
    }

    /**
     * Find token password reset
     *
     * @param  [string] $token
     * @return [string] message
     * @return [json] passwordReset object
     */
    public function find($token)
    {
        $passwordReset = PatientPasswordReset::where('token', $token)
            ->first();
        if (!$passwordReset) {
            return false;
        }

        if (Carbon::parse($passwordReset->updated_at)->addMinutes(720)->isPast()) {
            $passwordReset->delete();
            return false;
        }
        return $passwordReset;
    }

    /**
     *
     * @OA\Post(
     *   path="/api/webiste/auth/resetpassword/verify/{token}",
     *   summary="Reset password",
     *   description="To verify reset password token",
     *   tags={"Website"},
     *   @OA\Parameter( name="token", in="path", required=true, description="reset password TOKEN"),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=500, description="Invalid Token"),
     * )
     *
     *
     * @return Response
     */
    public function verifyToken($token): Response
    {
        $verifyToken = $this->find($token);
        if ($verifyToken) {
            return ResponseBuilder::asSuccess()->withMessage('token_verified')->withData([
                'status' => 'ok'
            ])->build();
        }
        return ResponseBuilder::asError(404)->withMessage('this_password_reset_token_is_invalid')->build();

    }


}