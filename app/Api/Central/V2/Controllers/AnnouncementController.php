<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AnnouncementController extends Controller
{

    /**
     * Create a new AnnouncementController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:announcements-list', ['only' => ['index', 'show']]);
        $this->middleware('permission:announcements-create', ['only' => ['store']]);
        $this->middleware('permission:announcements-edit', ['only' => ['update']]);
        $this->middleware('permission:announcements-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/announcements",
     *   tags={"BACKOFFICE"},
     *   summary="Get all announcements with filters",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $announcements = Announcement::withCount('views')->orderBy($order_by, $order);

        if ($request->filled('is_enabled')) {
            $announcements->where('is_enabled', $request->is_enabled);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $announcements->where(function ($q) use ($search) {
                $q->where('title_fr', 'ilike', "%$search%")
                    ->orWhere('title_en', 'ilike', "%$search%")
                    ->orWhere('title_ar', 'ilike', "%$search%")
                    ->orWhere('title_dr', 'ilike', "%$search%");
            });
        }

        $list_announcements = $announcements->paginate($offset);

        $items = $list_announcements->getCollection()->map->toArray();

        $data = array_merge($list_announcements->toArray(), [
            'data' => $items,
            'order_by' => $order_by,
            'order' => $order
        ]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/announcements/{id}",
     *   tags={"BACKOFFICE"},
     *   summary="Get a single announcement by ID",
     *   description="Returns a single announcement with multilingual fields",
     *   @OA\Parameter(
     *     name="id",
     *     in="path",
     *     required=true,
     *     description="ID of the announcement",
     *     @OA\Schema(type="integer", example=1)
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="Successful operation",
     *     @OA\JsonContent(
     *       @OA\Property(property="success", type="boolean", example=true),
     *       @OA\Property(property="data", ref="#/components/schemas/AnnouncementRequest")
     *     )
     *   ),
     *   @OA\Response(response=404, description="Announcement not found"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     */
    public function show($id)
    {
        $announcement = Announcement::withCount('views')->find($id);

        if (!$announcement) {
            return ResponseBuilder::asError(404)
                ->withMessage('announcement_not_found')
                ->build();
        }

        return ResponseBuilder::asSuccess()
            ->withData($announcement->toArray())
            ->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/announcements",
     *   summary="Add an announcement",
     *   tags={"BACKOFFICE"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Announcement object",
     *         @OA\JsonContent(ref="#/components/schemas/AnnouncementRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     * @param Request $request
     */
    public function store(Request $request)
    {
        $rules = [
            'title_fr' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_dr' => 'nullable|string|max:255',
            'body_fr' => 'nullable|string',
            'body_en' => 'nullable|string',
            'body_ar' => 'nullable|string',
            'body_dr' => 'nullable|string',
            'banner_path_fr' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'banner_path_en' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'banner_path_ar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'banner_path_dr' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'start_date' => 'required|numeric',
            'expiry_date' => 'required|numeric|gt:start_date',
            'is_enabled' => 'boolean'
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $data = $validator->validated();
        $data['created_by'] = auth('central-api')->id();

        foreach (['fr', 'en', 'ar', 'dr'] as $lang) {
            $field = "banner_path_$lang";
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $extension = $file->getClientOriginalExtension();
                $fileName = 'banner_' . Str::uuid() . '.' . $extension;
                $path = "announcements/banners/{$fileName}";

                Storage::put($path, file_get_contents($file));
                $data[$field] = $path;
            }
        }

        $announcement = Announcement::create($data);
        return ResponseBuilder::success($announcement->toArray());
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/announcements/{id}",
     *   summary="Update an announcement",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *       name="id",
     *       in="path",
     *       required=true,
     *       description="Announcement ID",
     *       @OA\Schema(type="integer", example=1)
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Announcement data to update",
     *         @OA\JsonContent(ref="#/components/schemas/AnnouncementRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=404, description="Announcement not found"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     * @param Request $request
     * @param int $id
     */
    public function update(Request $request, $id)
    {
        $announcement = Announcement::find($id);
        if (!$announcement) {
            return ResponseBuilder::asError(404)->withMessage('announcement_not_found')->build();
        }

        $rules = [
            'title_fr' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_dr' => 'nullable|string|max:255',
            'body_fr' => 'nullable|string',
            'body_en' => 'nullable|string',
            'body_ar' => 'nullable|string',
            'body_dr' => 'nullable|string',
            'banner_path_fr' => 'sometimes|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'banner_path_en' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'banner_path_ar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'banner_path_dr' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'start_date' => 'sometimes|numeric',
            'expiry_date' => 'required_if:start_date,!=,null|numeric|gt:start_date',
            'is_enabled' => 'sometimes|boolean'
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $data = $validator->validated();

        foreach (['fr', 'en', 'ar', 'dr'] as $lang) {
            $field = "banner_path_$lang";

            if ($request->hasFile($field)) {
                // Delete old file if exists
                if ($announcement->$field) {
                    Storage::delete($announcement->$field);
                }

                $file = $request->file($field);
                $extension = $file->getClientOriginalExtension();
                $fileName = 'banner_' . Str::uuid() . '.' . $extension;
                $path = "announcements/banners/{$fileName}";

                Storage::put($path, file_get_contents($file));
                $data[$field] = $path;
            }
        }

        $announcement->update($data);

        return ResponseBuilder::success($announcement->toArray());
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/announcements/{id}",
     *   summary="Delete announcement",
     *   tags={"BACKOFFICE"},
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="announcement id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function destroy(int $id)
    {
        $announcement = Announcement::find($id);
        if (!$announcement) {
            return ResponseBuilder::asError(404)->withMessage('announcement_not_found')->build();
        }

        foreach (['fr', 'en', 'ar', 'dr'] as $lang) {
            $field = "banner_path_$lang";
            if (!empty($announcement->$field)) {
                Storage::delete($announcement->$field);
            }
        }

        if ($announcement->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('announcement_deleted')->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an_error_happened_while_deleting_the_announcement')->build();
    }
}
