<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Blacklist;
use Auth;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;

class LoginController extends Controller
{
    /**
     * @OA\Post(
     *   path="/api/mobile/auth/login",
     *   summary="Log the user in",
     *   description="To do the login and get your access token",
     *   tags={"MOBILE"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Login object",
     *         @OA\JsonContent(ref="#/components/schemas/LoginRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/LoginResponse"),
     *   ),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function login(Request $request): Response
    {
        $rules = [
            'email' => 'required|email',
            'password' => 'required',
            'device_language' => 'nullable|string|in:fr,en,ar,dr',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $credentials = $request->only(['email', 'password']);
        if (isset($credentials['email'])) {
            $credentials['email'] = strtolower($credentials['email']);
        }

        $user = Auth::guard('mobile-api')->getProvider()->retrieveByCredentials($credentials);
        if ($user) {
            $blacklist = Blacklist::where('patient_uuid', $user->id)
                ->where(function ($query) {
                    $query->where('is_permanent', true);
                })->first();

            if ($blacklist) {
                return ResponseBuilder::asError(423)->withMessage('user_blacklisted')->build();
            }
            $temporarily_locked = Blacklist::where('patient_uuid', $user->id)
                ->where(function ($query) {
                    $query->where('blacklisted_until', '>', Carbon::now());
                })->first();

            if ($temporarily_locked) {
                return ResponseBuilder::asError(423)->withMessage('temporarily_locked')->build();
            }

        }

        $credentials['email_verified'] = 0;

        $not_verified = Auth::guard('mobile-api')->validate($credentials);
        if ($not_verified) {
            return ResponseBuilder::asError(403)->withMessage('email_not_verified')->build();
        }

        $credentials['email_verified'] = 1;

        try {
            $token = Auth::guard('mobile-api')->attempt($credentials);
            if (!$token) {
                return ResponseBuilder::error(403);
            }
        } catch (JWTException $e) {
            return ResponseBuilder::error(500);
        }

        $user = Auth::guard('mobile-api')->user();
        if ($request->filled('device_language')) {
            $user->update(['device_language' => $request->input('device_language')]);
        }

        $data = [
            'status' => 'ok',
            'token' => $token,
            'user' => $user->mobileToArray(),
            'expires_in' => Auth::guard('mobile-api')->factory()->getTTL() * 60
        ];

        return ResponseBuilder::success($data);
    }
}
