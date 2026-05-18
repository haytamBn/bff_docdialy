<?php

namespace App\Api\Website\V2\Controllers;

use App\Api\Website\V2\Requests\LoginRequest;
use App\Http\Controllers\Controller;
use App\Models\Central\Blacklist;
use Auth;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\JWTAuth;


/**
 * Class LoginController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Auth Website",
 *     description="API Endpoints of Authentification"
 * )
 */
class LoginController extends Controller
{
    /**
     * Log the user in
     * @param JWTAuth $JWTAuth
     * @return \Symfony\Component\HttpFoundation\Response
     * @property string $password
     *
     * @OA\Schema(
     *     schema="LoginWebsiteResponse",
     *     type="object",
     *     title="Website LoginResponse",
     *     properties={
     *         @OA\Property(property="success", type="boolean"),
     *         @OA\Property(property="code", type="integer"),
     *         @OA\Property(property="locale", type="string"),
     *         @OA\Property(property="message", type="string"),
     *         @OA\Property(property="data", type="object", properties={
     *             @OA\Property(property="status", type="string"),
     *             @OA\Property(property="token", type="string"),
     *             @OA\Property(property="expires_in", type="integer")
     *         }),
     *
     *     }
     * )
     * @OA\Post(
     *   path="/api/website/auth/login",
     *   summary="Log the user in",
     *   description="To do the login and get your access token",
     *   tags={"Website"},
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
     *
     *
     * )
     *
     * @property string $email
     */
    public function login(Request $request, JWTAuth $JWTAuth)
    {
        $credentials = $request->only(['email', 'password']);

        $rules = [
            'email' => 'required|email',
            'password' => 'required'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if (isset($credentials['email'])) {
            $credentials['email'] = strtolower($credentials['email']);
        }

        $user = Auth::guard('website-api')->getProvider()->retrieveByCredentials($credentials);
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

        $not_verified = Auth::guard('website-api')->validate($credentials);
        if ($not_verified) {
            return ResponseBuilder::asError(403)->withMessage('email_not_verified')->build();
        }

        $credentials['email_verified'] = 1;

        try {

            $token = Auth::guard('website-api')->attempt($credentials);

            if (!$token) {
                return ResponseBuilder::error(403);
            }

        } catch (JWTException $e) {
            return ResponseBuilder::error(500);
        }

        $patient = Auth::guard('website-api')->user();
        $data = [
            'status' => 'ok',
            'token' => $token,
            'patient' => $patient,
            'expires_in' => Auth::guard('website-api')->factory()->getTTL() * 60
        ];
        return ResponseBuilder::success($data);

    }

}
