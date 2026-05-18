<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\StaticSetting;
use Illuminate\Http\Request;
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
        $this->middleware('mobile.guard', ['only' => []]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/website/static-settings",
     *   summary="Get static-settings",
     *   tags={"MOBILE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param Request $request
     */
    public function getStaticSettings(Request $request): Response
    {
        return response()->json(StaticSetting::select(['key', 'value'])->get()->toArray());
    }
}
