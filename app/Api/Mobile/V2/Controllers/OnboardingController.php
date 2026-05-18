<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\OnboardingGroup;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class OnboardingController extends Controller
{

    /**
     * Get the Onboarding list
     * @OA\Get(
     *   path="/api/mobile/onboarding",
     *   summary="current onboarding data",
     *   description="to get current onboarding data",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $OnboardingGroup = OnboardingGroup::where('lang', $request->header('lang', 'fr'))
            ->where('status', true)
            ->first();
        
        if (!$OnboardingGroup) {
            return ResponseBuilder::asError(404)->withMessage('onboarding_not_found')->build();
        }
        $onboarding = $OnboardingGroup->onboarding()->orderBy('order', 'asc')->get();
        return ResponseBuilder::success($onboarding->toArray());
    }
}
