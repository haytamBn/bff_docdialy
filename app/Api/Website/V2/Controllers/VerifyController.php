<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\VerificationEmailJob;
use App\Models\Central\CentralPatient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class VerifyController extends Controller
{
    public function VerifyToken(Request $request, $token = null)
    {
        $rules = [
            'email' => 'required|email',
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

    public function VerifyEmail(Request $request)
    {
        $rules = [
            'email' => 'required|email',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $patient = CentralPatient::where('email', $request->email)->where('email_verified', false)->first();

        if ($patient === null) {
            return ResponseBuilder::asError(422)->withMessage("invalid_email")->build();
        }
        $patient->email_verification_token = sprintf('%06d', random_int(0, 999999));
        $patient->save();
        VerificationEmailJob::dispatch($patient->email, $request->lang, $patient);

        return ResponseBuilder::success(['email' => $patient->email ?? null]);

    }

}