<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Citation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class CitationController extends Controller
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
     *   path="/api/backoffice/citations",
     *   tags={"BACKOFFICE"},
     *   summary="Get Citations",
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
        $citations = Citation::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $citations = $citations->where(function ($query) use ($request) {
                $query->where('content', 'ILIKE', '%' . $request->keyword . '%')
                    ->orWhere('author', 'ILIKE', '%' . $request->keyword . '%');
            });
        }

        $list_citations = $citations->paginate($offset);
        foreach($list_citations as $key => $citation){
            $list_citations[$key] = $citation->toArray();
        }

        $data = array_merge($list_citations->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/citations",
     *   summary="Add citations",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="citationsobject",
     *         @OA\JsonContent(ref="#/components/schemas/CitationRequest")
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
            'author' => 'required|string|max:255',
            'content' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $citation = Citation::create([
            'content' => $request->content,
            'author' => $request->author,
        ]);

        return ResponseBuilder::success($citation->toArray());
    }


    /**
     * @OA\Patch(
     *   path="/api/backoffice/citations/{id}",
     *   summary="Update citation",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="citation id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="citation object",
     *         @OA\JsonContent(ref="#/components/schemas/CitationRequest")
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
        $citation = Citation::find($id);
        if (!$citation) {
            return ResponseBuilder::asError(404)->withMessage('citation_not_found')->build();
        }

        $rules = [
            'author' => 'string|required',
            'content' => 'string|required',
            'active' => 'boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $citation->fill($request->all());
        if ($request->has('active')) {
            $citation->active = $request->active;
        }

        $citation->save();

        return ResponseBuilder::success($citation->toArray());
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/citations/{id}",
     *   summary="delete citation",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="citation id"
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
    public function destroy($id): Response
    {
        $citation = Citation::find($id);
        if (!$citation) {
            return ResponseBuilder::asError(404)->withMessage('citation_not_found')->build();
        }

        if ($citation->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('citation')->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an_error_happened_while_deleting_the_citation.')->build();
    }

    public function activate(Request $request, int $id): Response
    {
        $citation = Citation::find($id);
        if (! $citation) {
            return ResponseBuilder::asError(404)->withMessage('citation_not_found')->build();
        }

        $rules = [
            'active' => 'boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $citation->active = $request->active;
        $citation->save();

        return ResponseBuilder::success($citation->toArray());
    }
}
