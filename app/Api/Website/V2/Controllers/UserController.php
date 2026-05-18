<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralAppointment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    /**
     * Get the authenticated User
     * @OA\Get(
     *   path="/api/website/me",
     *   summary="current user data",
     *   description="to get current user data",
     *   tags={"Website"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function me(): Response
    {
        $user = Auth::guard('website-api')->user();
        $now = Carbon::now()->getTimestamp();
        $centralAppointments = CentralAppointment::where('central_patient_id', $user->id)
            ->where('start_date', '>=', $now)
            ->where('status', 'pending')
            ->orderBy('start_date', 'asc')
            ->get();

        $data = [
            'upcoming_appointments' => $centralAppointments,
            'upcoming_appointments_count' => $centralAppointments->count(),
            'user' => $user->toArray(),
        ];

        return ResponseBuilder::success($data);
    }
}
