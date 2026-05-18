<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\UsefulResource;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Storage;
use Symfony\Component\HttpFoundation\Response;

class UsefulResourceController extends Controller
{
    /**
     * Create a new UsefulResourceController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:mobile-settings-list|mobile-settings-create|mobile-settings-edit|mobile-settings-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:mobile-settings-create', ['only' => ['create', 'store', 'import','upsert']]);
        $this->middleware('permission:mobile-settings-edit', ['only' => ['edit', 'update','upsert']]);
        $this->middleware('permission:mobile-settings-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/useful_ressources",
     *   tags={"BACKOFFICE"},
     *   summary="Get useful_ressources",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'order');
        $order = $request->query('order', 'asc');
        $type = $request->query('type', 'emergency');
        $keyword = $request->query('keyword');
        $useful_resources = UsefulResource::where('type', $type)->orderBy($order_by, $order);
        if ($keyword) {
            $useful_resources->where(DB::raw("CONCAT(label_fr, ' ', label_en, ' ', label_ar)"), 'ILIKE', "%{$keyword}%");
        }
        $useful_resources = $useful_resources->paginate($offset);

        $data = array_merge($useful_resources->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/useful_ressources",
     *   summary="Add useful_ressources",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="useful_ressources icon object",
     *         @OA\JsonContent(ref="#/components/schemas/UsefulResourceRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */

    public function store(Request $request)
    {
        $rules = [
            'label_en' => 'required|string|max:255',
            'label_fr' => 'required|string|max:255',
            'label_ar' => 'required|string|max:255',
            'path' => 'required|image|mimes:svg|max:2048', // 2MB
            'type' => 'sometimes|in:link,emergency,mail,other',
            'value' => 'nullable|string|max:255',
            'order' => 'nullable|integer',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withData((array)$v->errors())->build();
        }

        $useful_resource = new UsefulResource();

        if ($request->hasFile('path')) {
            $file = $request->file('path');
            $timestamp = Carbon::now()->timestamp;
            $file_name = $file->getClientOriginalName();
            $environment = app()->environment();
            $path = Storage::putFile(
                "backoffice/uploads/useful_ressources/{$file_name}-{$environment}-{$timestamp}",
                $file
            );
            $useful_resource->path = $path;
            $useful_resource->file_name = $file_name;
        }

        $useful_resource->label_en = $request->input('label_en');
        $useful_resource->label_fr = $request->input('label_fr');
        $useful_resource->label_ar = $request->input('label_ar');
        $useful_resource->save();

        return ResponseBuilder::asSuccess()
            ->withHttpCode(201)
            ->withMessage('useful_resource_created_successfully')
            ->withData($useful_resource->toArray())
            ->build();
    }

    public function deleteImage($id)
    {
        $useful_resource = UsefulResource::find($id);

        if (!$useful_resource) {
            return ResponseBuilder::asError(404)
                ->withMessage('useful_ressource_not_found')
                ->build();
        }

        if ($useful_resource->path && Storage::exists($useful_resource->path)) {
            Storage::delete($useful_resource->path);

            $useful_resource->path = null;
            $useful_resource->file_name = null;
            $useful_resource->save();

            return ResponseBuilder::asSuccess()
                ->withHttpCode(200)
                ->withMessage('useful_ressource_image_deleted_successfully')
                ->build();
        }

        return ResponseBuilder::asError(404)
            ->withMessage('image_not_found')
            ->build();
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/useful_ressources/{id}",
     *   summary="delete useful_resource",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="$useful_resource id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @return Response
     */
    public function destroy(int $id): Response
    {
        $useful_resource = UsefulResource::find($id);
        if (!$useful_resource) {
            return ResponseBuilder::asError(404)->withMessage('useful_resource_not_found')->build();
        }

        if (Storage::exists($useful_resource->path)) {
            Storage::delete($useful_resource->path);
        }
        $useful_resource->delete();
        return ResponseBuilder::success(['message' => 'useful_resource_deleted_successfully']);
    }

    public function updateOrder(Request $request)
    {
        // Validation
        $v = Validator::make($request->all(), [
            'resources' => ['required', 'array', 'min:1'],
            'resources.*.id' => ['nullable', 'integer', 'exists:useful_resources,id'],
            'resources.*.label_fr' => ['required_without:resources.*.id', 'string', 'max:255'],
            'resources.*.label_en' => ['required_without:resources.*.id', 'string', 'max:255'],
            'resources.*.label_ar' => ['required_without:resources.*.id', 'string', 'max:255'],
            'resources.*.file_name' => ['nullable', 'string', 'max:255'],
            'resources.*.path' => ['nullable', 'string', 'max:2048'],
            'resources.*.type' => ['sometimes', 'in:link,emergency,mail,other'],
            'resources.*.value' => ['nullable', 'string', 'max:2048'],
            'resources.*.order' => ['nullable', 'integer'],
            'resources.*.is_active' => ['nullable', 'boolean'],
        ]);


        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withData((array)$v->errors())->build();
        }

        $items = $request->input('resources', []);

        // ⚙️ Transaction automatique
        $updatedOrCreated = DB::transaction(function () use ($items) {
            $results = [];

            foreach ($items as $key => $item) {
                $order = array_key_exists('order', $item) ? (int)$item['order'] : $key;

                if (array_key_exists('id', $item) && !empty($item['id'])) {
                    // 🔁 Mise à jour
                    $resource = UsefulResource::find($item['id']);
                    $resource->update([
                        'label_fr' => $item['label_fr'] ?? $resource->label_fr,
                        'label_en' => $item['label_en'] ?? $resource->label_en,
                        'label_ar' => $item['label_ar'] ?? $resource->label_ar,
                        'file_name' => $item['file_name'] ?? $resource->file_name,
                        'path' => $item['path'] ?? $resource->path,
                        'type' => $item['type'] ?? $resource->type,
                        'value' => $item['value'] ?? $resource->value,
                        'order' => $order,
                        'is_active' => array_key_exists('is_active', $item) ? (bool)$item['is_active'] : $resource->is_active,
                    ]);
                } else {
                    // 🆕 Création
                    $resource = UsefulResource::create([
                        'label_fr' => $item['label_fr'],
                        'label_en' => $item['label_en'],
                        'label_ar' => $item['label_ar'],
                        'file_name' => $item['file_name'] ?? null,
                        'path' => $item['path'] ?? null,
                        'type' => $item['type'] ?? 'link',
                        'value' => $item['value'] ?? null,
                        'order' => $order,
                        'is_active' => array_key_exists('is_active', $item) ? (bool)$item['is_active'] : true,
                    ]);
                }

                $results[] = $resource->fresh();
            }

            return $results;
        });

        return response()->json([
            'message' => 'Resources upserted and ordered successfully.',
            'data' => collect($updatedOrCreated)->sortBy('order')->values()->all(),
        ]);
    }

    /**
     * @OA\Put(
     *   path="/api/backoffice/useful_ressources/{id}",
     *   summary="Update a useful ressource",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *       name="id",
     *       in="path",
     *       required=true,
     *       description="useful ressource ID",
     *       @OA\Schema(type="string")
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Useful resource object",
     *         @OA\JsonContent(ref="#/components/schemas/UsefulResourceRequest")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     *
     * @param Request $request
     * @param string $id
     * @return Response
     */
    public function update(Request $request, string $id)
    {
        $useful_resource = UsefulResource::find($id);
        if (!$useful_resource) {
            return ResponseBuilder::asError(404)->withMessage('useful_ressource_not_found')->build();
        }

        $rules = [
            'label_en' => 'string',
            'label_fr' => 'sometimes|required|string|max:255',
            'label_ar' => 'sometimes|required|string|max:255',
            'path' => 'nullable|image|mimes:svg|max:2048',
            'type' => 'sometimes|in:link,emergency,mail,other',
            'value' => 'nullable|string|max:255',
            'order' => 'nullable|integer',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withData((array)$v->errors())->build();
        }

        if ($request->hasFile('path')) {
            if (Storage::exists($useful_resource->path)) {
                Storage::delete($useful_resource->path);
            }

            $file = $request->file('path');
            $timestamp = Carbon::now()->timestamp;
            $file_name = $file->getClientOriginalName();
            $environment = app()->environment();
            $path = Storage::putFile(
                "backoffice/uploads/useful_ressources/{$file_name}-{$environment}-{$timestamp}",
                $file
            );
            $useful_resource->path = $path;
            $useful_resource->file_name = $file_name;
        }

        $useful_resource->label_en = $request->input('label_en');
        $useful_resource->label_fr = $request->input('label_fr');
        $useful_resource->label_ar = $request->input('label_ar');
        $useful_resource->save();

        return ResponseBuilder::asSuccess()->withMessage('useful_resource_updated_successfully')->withData($useful_resource->toArray())->build();
    }

    /**
     * @OA\Post(
     *   path="/api/backoffice/useful_ressources/upsert",
     *   summary="Create, update, or reorder multiple useful ressources",
     *   description="This endpoint allows batch creation, update, and ordering of multiple useful ressources. Each item may include its ID (to update) or omit it (to create a new one). The 'order' field defines display priority. Optionally, each resource can include an SVG file upload for the 'path' attribute.",
     *   tags={"BACKOFFICE"},
     *
     *   @OA\RequestBody(
     *       required=true,
     *       description="List of useful ressources to create or update",
     *       @OA\MediaType(
     *           mediaType="multipart/form-data",
     *           @OA\Schema(
     *               type="object",
     *               @OA\Property(
     *                   property="resources",
     *                   type="array",
     *                   @OA\Items(
     *                       type="object",
     *                       @OA\Property(
     *                           property="id",
     *                           type="integer",
     *                           example=1,
     *                           description="Existing resource ID (omit to create a new one)"
     *                       ),
     *                       @OA\Property(
     *                           property="label_en",
     *                           type="string",
     *                           example="Police emergency number",
     *                           description="Resource label in English"
     *                       ),
     *                       @OA\Property(
     *                           property="label_fr",
     *                           type="string",
     *                           example="Numéro d'urgence de la police",
     *                           description="Resource label in French"
     *                       ),
     *                       @OA\Property(
     *                           property="label_ar",
     *                           type="string",
     *                           example="رقم الطوارئ للشرطة",
     *                           description="Resource label in Arabic"
     *                       ),
     *                       @OA\Property(
     *                           property="type",
     *                           type="string",
     *                           enum={"link", "emergency", "mail", "other"},
     *                           example="emergency",
     *                           description="Type of the resource"
     *                       ),
     *                       @OA\Property(
     *                           property="value",
     *                           type="string",
     *                           example="+212 19",
     *                           description="Value of the resource (URL, email or phone number)"
     *                       ),
     *                       @OA\Property(
     *                           property="order",
     *                           type="integer",
     *                           example=1,
     *                           description="Display order for the resource"
     *                       ),
     *                       @OA\Property(
     *                           property="is_active",
     *                           type="boolean",
     *                           example=true,
     *                           description="Whether the resource is active"
     *                       ),
     *                       @OA\Property(
     *                           property="path",
     *                           type="string",
     *                           format="binary",
     *                           description="Optional SVG file to upload for this resource"
     *                       )
     *                   )
     *               )
     *           )
     *       )
     *   ),
     *
     *   @OA\Response(
     *       response=200,
     *       description="Resources successfully upserted and ordered",
     *       @OA\JsonContent(
     *           type="object",
     *           @OA\Property(property="success", type="boolean", example=true),
     *           @OA\Property(property="message", type="string", example="useful_resources_upserted_successfully"),
     *           @OA\Property(
     *               property="data",
     *               type="array",
     *               @OA\Items(ref="#/components/schemas/UsefulResourceRequest")
     *           )
     *       )
     *   ),
     *
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=500, description="Internal server error"),
     *
     *   security={{"bearerAuth":{}}}
     * )
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function upsert(Request $request)
    {
        $v = Validator::make($request->all(), [
            'resources' => ['required', 'array', 'min:1'],
            'resources.*.id'        => ['nullable', 'integer', 'exists:useful_resources,id'],
            'resources.*.label_en'  => ['required_without:resources.*.id', 'string', 'max:255'],
            'resources.*.label_fr'  => ['required_without:resources.*.id', 'string', 'max:255'],
            'resources.*.label_ar'  => ['required_without:resources.*.id', 'string', 'max:255'],
            'resources.*.file'      => ['nullable', 'image', 'mimes:svg', 'max:2048'],
            'resources.*.type'      => ['sometimes', 'in:link,emergency,mail,other'],
            'resources.*.value'     => ['nullable', 'string', 'max:255'],
            'resources.*.order'     => ['nullable', 'integer'],
        ]);

        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withData((array)$v->errors())->build();
        }

        $items = $request->input('resources', []);

        try {
            $results = DB::transaction(function () use ($request, $items) {
                $touched = [];

                foreach ($items as $index => $item) {
                    $order = array_key_exists('order', $item) ? (int)$item['order'] : (int)$index;
                    $fileKey = "resources.$index.file";
                    $hasFile = $request->hasFile($fileKey);

                    if (!empty($item['id'])) {
                        // -------- UPDATE --------
                        $resource = UsefulResource::find($item['id']);
                        if (!$resource) {
                            throw new \RuntimeException('useful_ressource_not_found');
                        }
                        if (array_key_exists('label_en', $item)) $resource->label_en = $item['label_en'];
                        if (array_key_exists('label_fr', $item)) $resource->label_fr = $item['label_fr'];
                        if (array_key_exists('label_ar', $item)) $resource->label_ar = $item['label_ar'];
                        if (array_key_exists('type', $item))      $resource->type = $item['type'];
                        if (array_key_exists('value', $item))     $resource->value = $item['value'];
                        if (array_key_exists('is_active', $item)) $resource->is_active = (bool)$item['is_active'];

                        if ($hasFile) {
                            if ($resource->path && Storage::exists($resource->path)) {
                                Storage::delete($resource->path);
                            }
                            $file = $request->file($fileKey);
                            $timestamp   = Carbon::now()->timestamp;
                            $file_name   = $file->getClientOriginalName();
                            $environment = app()->environment();

                            $path = Storage::putFile(
                                "backoffice/uploads/useful_ressources/{$file_name}-{$environment}-{$timestamp}",
                                $file
                            );

                            $resource->path = $path;
                            $resource->file_name = $file_name;
                        }
                        $resource->order = $order;
                        $resource->save();
                        $touched[] = $resource->fresh();

                    } else {
                        // -------- CREATE --------
                        $resource = new UsefulResource();
                        $resource->label_en = $item['label_en'];
                        $resource->label_fr = $item['label_fr'];
                        $resource->label_ar = $item['label_ar'];
                        $resource->type      = array_key_exists('type', $item) ? $item['type'] : 'link';
                        $resource->value     = array_key_exists('value', $item) ? $item['value'] : null;
                        $resource->is_active = array_key_exists('is_active', $item) ? (bool)$item['is_active'] : true;

                        if ($hasFile) {
                            $file = $request->file($fileKey);
                            $timestamp   = Carbon::now()->timestamp;
                            $file_name   = $file->getClientOriginalName();
                            $environment = app()->environment();
                            $path = Storage::putFile(
                                "backoffice/uploads/useful_ressources/{$file_name}-{$environment}-{$timestamp}",
                                $file
                            );
                            $resource->path = $path;
                            $resource->file_name = $file_name;
                        }
                        $resource->order = $order;
                        $resource->save();
                        $touched[] = $resource->fresh();
                    }
                }
                return collect($touched)->sortBy('order')->values()->all();
            });

            return ResponseBuilder::asSuccess()
                ->withMessage('useful_resources_upserted_successfully')
                ->withData($results)
                ->build();
        } catch (\Throwable $e) {
            return ResponseBuilder::asError(500)->withMessage('useful_resources_upsert_failed')->build();
        }
    }
}

