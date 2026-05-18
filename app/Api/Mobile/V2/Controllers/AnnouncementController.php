<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Announcement;
use App\Models\Central\AnnouncementView;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class AnnouncementController extends Controller
{

    /**
     * Create a new AnnouncementController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('mobile.guard');
    }

    /**
     * @OA\Get(
     *   path="/api/mobile/announcements",
     *   summary="Get the latest unseen announcement",
     *   description="Fetches the most recent announcement that the user has not seen, marks it as viewed, and returns the localized content.",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=404, description="No new announcements found"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     */
    public function index(Request $request): Response
    {
        $user = auth('mobile-api')->user();
        $locale = $request->header('lang', "fr");

        $announcement = Announcement::active()
            ->whereDoesntHave('views', fn($q) => $q->where('central_patient_id', $user->id))
            ->orderByDesc('created_at')
            ->first();

        if (!$announcement) {
            return ResponseBuilder::asError(404)
                ->withMessage('no_new_announcements')
                ->build();
        }

        // Mark as viewed
        AnnouncementView::create([
            'announcement_id' => $announcement->id,
            'central_patient_id' => $user->id
        ]);

        return ResponseBuilder::success($announcement->mobileToArray($locale));
    }
}
