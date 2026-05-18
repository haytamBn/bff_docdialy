<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Cgu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class CguController extends Controller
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
     *   path="/api/backoffice/cgus",
     *   tags={"BACKOFFICE"},
     *   summary="Get Cgus",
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
        $cgus = Cgu::orderBy($order_by, $order);

        $list_cgus = $cgus->paginate($offset);
        foreach($list_cgus as $key => $cgu){
            $list_cgus[$key] = $cgu->toArray();
        }

        $data = array_merge($list_cgus->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/cgus",
     *   summary="Add Cgu",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="cgu object",
     *         @OA\JsonContent(ref="#/components/schemas/CguRequest")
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
            'name' => 'required|string|max:255',
            'content_html' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $cgu = Cgu::create([
            'content_html' => $request->content_html,
            'publication_date' => $request->publication_date,
            'name' => $request->name,
            'active' => $request->active,
        ]);

        return ResponseBuilder::success($cgu->toArray());
    }

    /**
     * @OA\Patch(
     *   path="/api/backoffice/cgus/{id}",
     *   summary="Update cgu",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cgu id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="cgu object",
     *         @OA\JsonContent(ref="#/components/schemas/CguRequest")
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
    public function update(Request $request, $id): Response
    {
        $cgu = Cgu::find($id);
        if (!$cgu) {
            return ResponseBuilder::asError(404)->withMessage('cgu_not_found')->build();
        }

        $rules = [
            'name' => 'required|string|max:255',
            'content_html' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $cgu->fill($request->all());
        $cgu->save();

        return ResponseBuilder::success($cgu->toArray());
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/cgu/{id}",
     *   summary="delete cgu",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="cgu id"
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
        $cgu = Cgu::find($id);
        if (!$cgu) {
            return ResponseBuilder::asError(404)->withMessage('cgu_not_found')->build();
        }

        if ($cgu->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('cgu')->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an_error_happened_while_deleting_the_cgu.')->build();
    }

    public function activate(int $id): Response
    {
        $cgu = Cgu::find($id);
        if (!$cgu) {
            return ResponseBuilder::asError(404)->withMessage('cgu_not_found')->build();
        }

        Cgu::where('id', '!=', $id)->update(['active' => false]);

        $cgu->active = true;
        $cgu->save();

        return ResponseBuilder::success($cgu->toArray());
    }
}