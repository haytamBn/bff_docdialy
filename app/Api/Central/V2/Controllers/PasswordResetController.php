<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\ResetPassword as PasswordReset;
use App\Models\Central\User;
use App\Notifications\PasswordResetSuccess;
use App\Notifications\ResetPasswordNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;


class PasswordResetController extends Controller
{
    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/auth/recovery",
     *   summary="Forgot password",
     *   description="To recover your credentials",
     *   tags={"BACKOFFICE"},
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
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('We can\'t find a user with that e-mail address.')->build();
        }

        $passwordReset = PasswordReset::updateOrCreate(
            ['email' => $user->email],
            [
                'email' => $user->email,
                'token' => Str::random(60)
            ]
        );
        if ($user && $passwordReset) {
            $user->notify(
                new ResetPasswordNotification($passwordReset->token)
            );
        }

        return ResponseBuilder::asSuccess()->withMessage('We have e-mailed your password reset link!')->withData([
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
        $passwordReset = PasswordReset::where('token', $token)
            ->first();
        if (!$passwordReset) {
            return ResponseBuilder::asError(404)->withMessage('This password reset token is invalid.')->build();
        }


        if (Carbon::parse($passwordReset->updated_at)->addMinutes(720)->isPast()) {
            $passwordReset->delete();
            return ResponseBuilder::asError(404)->withMessage('This password reset token is invalid.')->build();

        }
        return $passwordReset;
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/auth/reset",
     *   summary="Reset password",
     *   description="To recover your credentials",
     *   tags={"BACKOFFICE"},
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
     * @return MarcinOrlowski\ResponseBuilder\ResponseBuilder
     */
    public function reset(Request $request)
    {

        $rules = [
            'password' => 'required|string|confirmed',
            'token' => 'required|string'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $passwordReset = PasswordReset::where('token', $request->token)
            ->first();
        if (!$passwordReset) {
            return ResponseBuilder::asError(404)->withMessage('This password reset token is invalid.')->build();
        }


        if (Carbon::parse($passwordReset->updated_at)->addMinutes(config('auth.passwords.users.expire') * 60)->isPast()) {
            $passwordReset->delete();
            return ResponseBuilder::asError(404)->withMessage('This password reset token is expired.')->build();

        }

        $user = User::where('email', $passwordReset->email)->first();
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('We can\'t find a user with that e-mail address.')->build();
        }

        $user->password = $request->password;
        $user->save();
        $passwordReset->delete();
        $user->notify(new PasswordResetSuccess());


        return ResponseBuilder::asSuccess()->withMessage('your password is changed')->withData([
            'status' => 'ok'
        ])->build();
    }
}