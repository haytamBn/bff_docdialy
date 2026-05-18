<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\PushBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    /**
     * Create a new NotificationController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:notification-list', ['only' => ['index', 'show']]);
        $this->middleware('permission:notification-create', ['only' => ['store']]);
        $this->middleware('permission:notification-edit', ['only' => ['update']]);
        $this->middleware('permission:notification-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/notifactions",
     *   tags={"BACKOFFICE"},
     *   summary="Get all notifications",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index(Request $request): Response
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $notifications = PushBatch::query()
            ->orderBy($order_by, $order);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $search = trim($request->keyword);
            $notifications->where(function ($q) use ($search) {
                $q->where(DB::raw("CONCAT(title_fr, ' ', content_fr)"), 'ILIKE', "%".$search."%")
                    ->orWhere(DB::raw("CONCAT(title_en, ' ', content_en)"), 'ILIKE', "%".$search."%")
                    ->orWhere(DB::raw("CONCAT(title_ar, ' ', content_ar)"), 'ILIKE', "%".$search."%")
                    ->orWhere(DB::raw("CONCAT(title_dr, ' ', content_dr)"), 'ILIKE', "%".$search."%");
            });
        }

        if ($request->has('gender') && $request->filled('gender')) {
            $notifications->where('gender', $request->gender);
        }

        if ($request->has('status') && $request->filled('status')) {
            $notifications->where('status', $request->status);
        }

        $notifications = $notifications->paginate($offset, ['*'], 'page', $page);
        $data = array_merge($notifications->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/notifcations",
     *   summary="Add blog",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Noitification object",
     *         @OA\JsonContent(ref="#/components/schemas/NotificationRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function store(Request $request): Response
    {
        $rules = [
            'title_fr' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_dr' => 'nullable|string|max:255',
            'content_fr' => 'nullable|string',
            'content_en' => 'nullable|string',
            'content_ar' => 'nullable|string',
            'content_dr' => 'nullable|string',
            'gender' => 'nullable|string|in:male,female,all',
            'language_strategy' => 'nullable|string|in:user_preference,force_single',
            'forced_language' => 'required_if:language_strategy,force_single|string|in:fr,en,ar,dr',
            'scheduled_at' => 'required|numeric',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $data = $request->all();
        $data['user_id'] = auth('central-api')->id();
        
        $notification = PushBatch::create($data);

        return ResponseBuilder::success($notification->toArray());
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/notifications/{id}",
     *   summary="get notification",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="notification id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="PushBatch object",
     *         @OA\JsonContent(ref="#/components/schemas/PushBatchRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function show($id): Response
    {
        $notification = PushBatch::find($id);
        if (!$notification) {
            return ResponseBuilder::asError(404)->withMessage('notification_not_found')->build();
        }
        return ResponseBuilder::success($notification->toArray());
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/notifications/{id}",
     *   summary="Update a notification that hasnt been sent yet",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="notification id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="push batch object",
     *         @OA\JsonContent(ref="#/components/schemas/PushBatchRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function update(Request $request, $id): Response
    {
        $notification = PushBatch::find($id);
        if (!$notification) {
            return ResponseBuilder::asError(404)->withMessage('notification_not_found')->build();
        }

        if ($notification->status !== 'pending') {
            return ResponseBuilder::asError(400)->withMessage('notification_already_sent')->build();
        }

        if ($notification->scheduled_at <= now()->endOfDay()->timestamp) {
            return ResponseBuilder::asError(400)->withMessage('notification_must_be_in_the_future')->build();
        }

        $rules = [
            'title_fr' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_dr' => 'nullable|string|max:255',
            'content_fr' => 'nullable|string',
            'content_en' => 'nullable|string',
            'content_ar' => 'nullable|string',
            'content_dr' => 'nullable|string',
            'gender' => 'nullable|string|in:male,female,all',
            'language_strategy' => 'nullable|string|in:user_preference,force_single',
            'forced_language' => 'required_if:language_strategy,force_single|string|in:fr,en,ar,dr',
            'scheduled_at' => 'nullable|numeric',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $notification->update($request->all());

        return ResponseBuilder::success($notification->toArray());
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/notifications/{id}",
     *   summary="Delete push notif",
     *   tags={"BACKOFFICE"},
     *    @OA\Parameter(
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
        $notification = PushBatch::find($id);
        if (!$notification) {
            return ResponseBuilder::asError(404)->withMessage('notification_not_found')->build();
        }

        if ($notification->status !== 'pending') {
            return ResponseBuilder::asError(400)->withMessage('notification_already_sent')->build();
        }

        if ($notification->scheduled_at <= now()->endOfDay()->timestamp) {
            return ResponseBuilder::asError(400)->withMessage('notification_must_be_in_the_future')->build();
        }

        $notification->delete();
        return ResponseBuilder::success();
    }

}