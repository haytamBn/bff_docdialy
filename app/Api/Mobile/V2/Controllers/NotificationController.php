<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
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
     * @OA\Get(
     *   path="/api/mobile/notifications",
     *   summary="Get all notifications",
     *   description="list of notifications",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function index(Request $request): Response
    {
        $offset = $request->query('offset', 5);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $connected_user_id = auth('mobile-api')->id();

        $notifications = Notification::query()->with([
            'centralAppointment.doctor.specialities',
            'centralAppointment.doctor.city',
            'centralAppointment.doctor.country',
        ])
            //->whereHas('centralAppointment.doctor')
            //->where('type', 'appointment')
            ->where('central_patient_id', $connected_user_id)
            ->where(function ($query) {
                $query->where('type', '!=', 'appointment')
                    ->orWhere(function ($subQuery) {
                        $subQuery->where('type', 'appointment')
                            ->whereHas('centralAppointment.doctor');
                    });
            })
            ->orderBy('is_read', 'asc')
            ->orderBy($order_by, $order);

        if ($request->has('type') && $request->filled('type')) {
            $notifications = $notifications->where('type', $request->type);
        }

        $list_notifications = [];
        $notifications = $notifications->paginate($offset, ['*'], 'page', $page);
        foreach ($notifications as $key => $notification) {
            $list_notifications[$key] = $notification->mobileToArray($lang);
        }
        return response()->json($list_notifications);
    }

    /**
     *
     * @OA\Put( path="/api/mobile/notifications/mark-as-read",
     *   summary="mark notifications as read",
     *   tags={"MOBILE"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Notification object",
     *         @OA\JsonContent(ref="#/components/schemas/NotificationRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @param  Request  $request
     */
    public function markAsRead(Request $request): Response
    {
        $connected_user_id = auth('mobile-api')->id();

        $notifications_query = Notification::query()
            ->where('central_patient_id', $connected_user_id)
            ->where('is_read', false);

        $notifications_query->update(['is_read' => true]);

        return ResponseBuilder::success(['message' => 'notifications_marked_as_read_successfully']);
    }

    /**
     *
     * @OA\Put( path="/api/mobile/notifications/mark-as-visited",
     *   summary="mark notifications as visited",
     *   tags={"MOBILE"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Notification object",
     *         @OA\JsonContent(ref="#/components/schemas/NotificationRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @param  Request  $request
     */
    public function markAsVisited(Request $request): Response
    {
        $rules = [
            'notification_ids' => 'array|nullable',
            'notification_ids.*' => 'exists:notifications,id',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $connected_user_id = auth('mobile-api')->id();

        $notifications_query = Notification::query()
            ->where('central_patient_id', $connected_user_id)
            ->where('is_visited', false);

        if ($request->has('notification_ids')) {
            $notifications_query->whereIn('id', $request->notification_ids);
        }

        $notifications_to_update_count = $notifications_query->count();

        if ($notifications_to_update_count === 0) {
            return ResponseBuilder::asError(404)->withMessage('no_unvisited_notifications_found')->build();
        }

        $notifications_query->update(['is_visited' => true]);

        return ResponseBuilder::success(['message' => 'notifications_marked_as_visited_successfully']);
    }

    /**
     * @OA\Delete(
     *   path="/api/mobile/notifications/{id}",
     *   summary="Delete a notification",
     *   tags={"MOBILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="notification id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function destroy($id): Response
    {
        $connected_user_id = auth('mobile-api')->id();

        $notification = Notification::query()
            ->where('id', $id)
            ->where('central_patient_id', $connected_user_id)->first();
        if (!$notification) {
            return ResponseBuilder::asError(404)->withMessage('notification_not_found')->build();
        }

        $notification->delete();

        return ResponseBuilder::success();
    }
}
