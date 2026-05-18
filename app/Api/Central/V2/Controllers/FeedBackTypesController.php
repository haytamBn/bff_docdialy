<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\FeedbackType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;

class FeedBackTypesController extends Controller
{
    /**
     * Create a new ExamController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/feedback_types",
     *   tags={"BACKOFFICE"},
     *   summary="Get feedback_types",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function  index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $types = FeedbackType::orderBy($order_by, $order);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $types = $types->where(
                DB::raw("CONCAT(name_fr, ' ', name_en, ' ', name_ar)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $types = $types->paginate($offset, ['*'], 'page', $page);
        $data = array_merge($types->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

        /**
     *
     * @OA\Post(
     *   path="/api/backoffice/feedback_types",
     *   summary="Add feedback_types",
     *   tags={"BACKOFFICE"},
     * 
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
            'name_fr' => 'required|string',
            'name_en' => 'required|string',
            'name_ar' => 'required|string',
        ];
        $v = Validator::make($request->all(), $rules);

        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $storeTypes = FeedbackType::create([
            'name_fr' => $request->name_fr,
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
        ]);

        return ResponseBuilder::success($storeTypes->toArray());
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/feedback-types/{id}",
     *   summary="Delete feedback_types",
     *   tags={"BACKOFFICE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function destroy(Request $request, $id)
    {
        $type = FeedbackType::find($id);
        if (!$type) return ResponseBuilder::asError(404)->withMessage('type_not_found')->build();
        $type->delete();
        return ResponseBuilder::success();
    }
    
    public function listTypes(Request $request)
    {
        $lang = $request->header('lang', 'fr');
        $order_by = 'name_'.$lang ?? 'name_fr';
        $types = FeedbackType::orderBy($order_by, 'asc');

        $listTypes = [];
        foreach ($types->get() as $type) {
            $listTypes[] = $type->typeToArray($lang);
        }
        return ResponseBuilder::asSuccess()->withData($listTypes)->build();
    }

}

