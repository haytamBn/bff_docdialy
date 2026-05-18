<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralAppointment;
use App\Models\Central\CentralPatientDocument;
use App\Models\Central\Notification;
use Carbon\Carbon;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('mobile.guard');
    }


    /**
     * Get the authenticated User
     * @OA\Get(
     *   path="/api/mobile/me",
     *   summary="current user data",
     *   description="to get current user data",
     *   tags={"MOBILE"},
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
        $user = auth('mobile-api')->user();
        $now = Carbon::now()->timestamp;

        $notifications = Notification::query()
            ->whereIn('type', ['appointment', 'push_notification', 'document', 'increase_storage'])
            ->where('central_patient_id', $user->id)
            ->where('is_read', false);

        $upcoming_central_appointments = CentralAppointment::where('central_patient_id', $user->id)
            ->where('start_date', '>=', $now)
            ->where('status', '!=', 'canceled');

        $unviewed_documents = CentralPatientDocument::where('central_patient_id', $user->id)
            ->where('type', 'medical_document')
            ->whereHas('centralSharedDocuments', function ($query) {
                $query->where('shared_with', 'patient');
            })
            ->where('is_viewed', false)
            ->whereHas('medicalDocumentCategory', function ($query) {
                $query->whereNull('deleted_at');
            });;

        $data = [
            'user' => $user->mobileToArray(),
            'notifications' => $notifications->count() ?? 0,
            'upcoming_appointments' => $upcoming_central_appointments->count() ?? 0,
            'unviewed_documents_count' => $unviewed_documents->count() ?? 0,
        ];
        return ResponseBuilder::success($data);
    }
}
