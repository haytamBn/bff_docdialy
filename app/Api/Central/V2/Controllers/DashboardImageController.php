<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\DashboardImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class DashboardImageController extends Controller
{
    /**
     * Create a new ExamController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:repositories-list|repositories-create|repositories-edit|repositories-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:repositories-create', ['only' => ['create', 'store', 'import']]);
        $this->middleware('permission:repositories-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:repositories-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/wallpapers",
     *   tags={"BACKOFFICE"},
     *   summary="Get dashboard images",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function index(Request $request): Response
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $wallpapers = DashboardImage::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $wallpapers = $wallpapers->where(
                'name',
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $list_wallpapers = $wallpapers->paginate($offset);
        foreach($list_wallpapers as $key => $wallpaper){
            $list_wallpapers[$key] = $wallpaper->toArray();
        }

        $data = array_merge($list_wallpapers->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/wallpapers",
     *   summary="Add Dashboard Image",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="dashboard image object",
     *         @OA\JsonContent(ref="#/components/schemas/DashboardImageRequest")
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
    public function store(Request $request): Response
    {
        $rules = [
            'name' => 'required|string',
            'image' => 'required|mimes:svg|max:2097152', // 2MB
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], (array) $v->errors()->first());
        }

        if ($request->hasFile('image')) {
            $file = $request->file('image');

            $environment = app()->environment();

            if ($file->isValid()) {
                $uniqueId = Str::uuid();
                $path = \Storage::disk('scaleway')->putFile("backoffice/uploads/dashboardImage/{$request->name}-{$environment}-{$uniqueId}", $file);
                $dashboard_image = new DashboardImage();
                $dashboard_image->path = $path;
                $dashboard_image->name = $request->name;
                $dashboard_image->save();
            }

        }

        return ResponseBuilder::success(['message' => 'image_added_successfully']);
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/wallpapers/{id}",
     *   summary="delete wallpaper",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="wallpaper id"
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
        $image = DashboardImage::find($id);
        if (! $image) {
            return ResponseBuilder::asError(404)->withMessage('dashboard_image_not_found')->build();
        }

        if (\Storage::disk('scaleway')->exists($image->path)) {
            \Storage::disk('scaleway')->delete($image->path);
        }
        $image->delete();
        return ResponseBuilder::success(['message' => 'dashboard_image_deleted_successfully']);
    }

    public function activate(int $id): Response
    {
        $image = DashboardImage::find($id);
        if (! $image) {
            return ResponseBuilder::asError(404)->withMessage('dashboard_image_not_found')->build();
        }

        DashboardImage::where('id', '!=', $id)->update(['active' => false]);

        $image->active = true;
        $image->save();

        return ResponseBuilder::success($image->toArray());
    }
}
