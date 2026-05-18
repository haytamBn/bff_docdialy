<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralSharedDocuments;
use App\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     */
    public function __construct()
    {
    }

    /**
     * @OA\Get(
     *   path="/api/tenant/notifications",
     *   summary="Get all notifications",
     *   description="list of notifications",
     *   tags={"NOTIFICATION"},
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
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        // $lang = $request->header('lang', "fr");

        $connected_user_id = auth('api')->id();
        $this->purgeOrphanedCentralDocumentNotifications($connected_user_id);

        $batch_notifications = Notification::query()
            ->selectRaw('batch_uuid, COUNT(*) as documents_count, MAX(' . $order_by . ') as latest')
            ->where(function ($q) {
                $q->whereNull('scheduled_date')
                    ->orWhereDate('scheduled_date', '<=', today());
            })
            ->whereIn('type', ['document', 'vaccination'])
            ->where('tenant_doctor_id', $connected_user_id)
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->where('type', $request->type);
            })
            ->groupBy('batch_uuid')
            ->orderBy('latest', $order)
            ->paginate($offset, ['*'], 'page', $page);

        $batch_uuids = $batch_notifications->pluck('batch_uuid')->toArray();

        $notifications = Notification::query()->with([
            'centralSharedDocument.centralPatientDocument.medicalDocumentCategory',
        ])
            ->whereIn('batch_uuid', $batch_uuids)
            ->orderBy($order_by, $order)
            ->get()
            ->groupBy('batch_uuid');

        foreach ($batch_notifications as $key => $batch) {
            $batch_uuid = $batch->batch_uuid;
            $notifications_for_batch = $notifications->get($batch_uuid, collect());

            $first_document = $notifications_for_batch->first();

            $type = $first_document->type ?? 'document';
            switch ($type) {
                case 'document':
                    $custom_data = [
                        'medical_document' => optional(optional(optional(optional($first_document)->centralSharedDocument)->centralPatientDocument)->medicalDocumentCategory)->name_fr,
                        'is_temp' => optional(optional($first_document)->centralSharedDocument)->is_temp,
                        'shared_at' => optional(optional($first_document)->centralSharedDocument)->shared_at,

                        'central_patient_first_name' => optional(optional($first_document)->centralPatient)->first_name,
                        'central_patient_last_name' => optional(optional($first_document)->centralPatient)->last_name,
                        'central_patient_gender' => optional(optional($first_document)->centralPatient)->gender,
                    ];
                    break;
                case 'vaccination':
                    unset($batch_notifications[$key]['documents_count']);
                    $push_notifiable = optional($first_document)->pushNotifiable;
                    $custom_data = [
                        'patient_id' => optional(optional($push_notifiable)->patient)->id,
                        'patient_first_name' => optional(optional($push_notifiable)->patient)->first_name,
                        'patient_last_name' => optional(optional($push_notifiable)->patient)->last_name,
                        'patient_gender' => optional(optional($push_notifiable)->patient)->civility,

                        'expected_date' => optional($push_notifiable)->expected_date,
                        'vaccination_name' => optional($push_notifiable)->name
                            ?? optional(optional($push_notifiable)->vaccination)->name,
                    ];
                    break;
                default:
                    $custom_data = [];
                    break;
            }

            $batch_notifications[$key] = array_merge($batch->toArray(), $custom_data, [
                'tenant_id' => $first_document->tenant_id ?? null,
                'tenant_doctor_id' => $first_document->tenant_doctor_id ?? null,
                'title' => $first_document->title ?? null,
                'content' => $first_document->content ?? null,
                'type' => $type,
                'is_read' => $first_document->is_read ?? false,
                'is_visited' => $first_document->is_visited ?? false,
            ]);
        }
        $data = array_merge($batch_notifications->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function purgeOrphanedCentralDocumentNotifications($connected_user_id)
    {
        $referenced_ids = Notification::query()
            ->where('push_notifiable_type', CentralSharedDocuments::class)
            ->distinct()
            ->pluck('push_notifiable_id');

        $valid_ids = CentralSharedDocuments::query()
            ->whereIn('id', $referenced_ids)
            ->where('tenant_id', tenant('id'))
            ->where('central_doctor_tenant_id', $connected_user_id)
            ->pluck('id');

        Notification::query()
            ->where('push_notifiable_type', CentralSharedDocuments::class)
            ->whereNotIn('push_notifiable_id', $valid_ids)
            ->delete();
    }

    /**
     *
     * @OA\Put( path="/api/tenant/notifications/mark-as-read",
     *   summary="mark notifications as read",
     *   tags={"NOTIFICATION"},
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
        $connected_user_id = auth('api')->id();

        $notifications_query = Notification::query()
            ->where('tenant_doctor_id', $connected_user_id)
            ->where('is_read', false);

        $notifications_query->update(['is_read' => true]);

        return ResponseBuilder::success(['message' => 'notifications_marked_as_read_successfully']);
    }

    /**
     *
     * @OA\Put( path="/api/tenant/notifications/mark-as-visited",
     *   summary="mark notifications as visited",
     *   tags={"NOTIFICATION"},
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
            'notification_ids.*' => 'exists:notifications,batch_uuid',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $connected_user_id = auth('api')->id();

        $notifications_query = Notification::query()
            ->where('tenant_doctor_id', $connected_user_id)
            ->where('is_visited', false);

        if ($request->has('notification_ids')) {
            $notifications_query->whereIn('batch_uuid', $request->notification_ids);
        }

        $notifications_to_update_count = $notifications_query->count();

        if ($notifications_to_update_count === 0) {
            return ResponseBuilder::asError(404)->withMessage('no_unvisited_notifications_found')->build();
        }

        $batch_uuids = $notifications_query->pluck('batch_uuid')->filter()->unique()->values();

        if ($batch_uuids->isEmpty()) {
            return ResponseBuilder::asError(404)->withMessage('no_unvisited_notifications_found')->build();
        }

        Notification::whereIn('batch_uuid', $batch_uuids)
            ->where('is_visited', false)
            ->update(['is_visited' => true]);

        return ResponseBuilder::success(['message' => 'notifications_marked_as_visited_successfully']);
    }

    /**
     * @OA\Delete(
     *   path="/api/tenant/notifications/{id}",
     *   summary="Delete a notification",
     *   tags={"NOTIFICATION"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="notification id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function destroy($batch_uuid): Response
    {
        $connected_user_id = auth('api')->id();

        $notification = Notification::where('tenant_doctor_id', $connected_user_id)->where('batch_uuid', $batch_uuid);
        if (!$notification) {
            return ResponseBuilder::asError(404)->withMessage('notification_not_found')->build();
        }

        $notification->delete();

        return ResponseBuilder::success();
    }

    public function summary(Request $request): Response
    {
        $user_id = auth('api')->id();
        $this->purgeOrphanedCentralDocumentNotifications($user_id);

        $notifications = Notification::where('tenant_doctor_id', $user_id)
            ->where(function ($q) {
                $q->whereNull('scheduled_date')
                    ->orWhereDate('scheduled_date', '<=', today());
            })
            ->whereIn('type', ['document', 'vaccination'])
            ->where('is_read', false);

        $unread_count = $notifications->count();

        $new_notification = $notifications->where('created_at', '>=', now()->subHour())->orderBy('created_at',
            'desc')->first();

        $batch_uuid_count = $new_notification && $new_notification->batch_uuid && $new_notification->type === 'document'
            ? Notification::where('batch_uuid', $new_notification->batch_uuid)->count()
            : 0;

        return ResponseBuilder::success([
            'notifications' => $unread_count,
            'new_notification' => $new_notification ? array_merge(
                $new_notification->showToArray(), [
                'documents_count' => $batch_uuid_count
            ]) : null,
        ]);
    }
}
