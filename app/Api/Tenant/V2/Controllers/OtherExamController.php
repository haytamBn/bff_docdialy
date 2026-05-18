<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\OtherExam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class OtherExamController extends Controller
{

    /**
     * Create a new OtherExamController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:consultation-list|consultation-create|consultation-edit|consultation-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:consultation-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:consultation-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:consultation-delete', ['only' => ['destroy']]);
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(OtherExam $exam)
    {
        return [
            'id' => $exam->id,
            'name' => $exam->name,
            'code' => $exam->code,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/other/exams",
     *   tags={"OTHER_EXAM"},
     *   summary="Get Other Exams",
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
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'asc');
        $page = $request->query('page', 1);
        $otherExams = OtherExam::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $otherExams = $otherExams->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );
        }

        $other_exams = $otherExams->get()->toArray();

        foreach($other_exams as $key => $other_exam) {
            $other_exams[$key]['id_order']  = $other_exam['id']."-tenant";
            $other_exams[$key]['source']  = 'tenant';
        }

        $other_exams = $this->paginate($other_exams, $offset, $page);
        $data = array_merge($other_exams->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }






    /**
     *
     * @OA\Post(
     *   path="/api/tenant/other/exams",
     *   summary="Add Other Exam",
     *   tags={"OTHER_EXAM"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Other Exam object",
     *         @OA\JsonContent(ref="#/components/schemas/OtherExamRequest")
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
            'name' => 'required|string',
            'code' => 'string',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        if ($request->has('code')) {
            $otherExam = OtherExam::where([
                ['name', $request->name],
                ['code', $request->code]
            ])->first();
        } else {
            $otherExam = OtherExam::where([
                ['name', $request->name]
            ])->first();
        }


        if ($otherExam) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $otherExam = new OtherExam($request->all());

        $otherExam->save();

        return ResponseBuilder::success($this->toArray($otherExam));
    }


    /**
     * @OA\Schema(
     *     schema="UpdateOtherExamRequest",
     *     type="object",
     *     title="update Other Exam Request",
     *     required={"name"},
     *     properties={
     *         @OA\Property(property="name", type="string")
     *     }
     * )
     * @OA\Patch(
     *   path="/api/tenant/other/exams/{id}",
     *   summary="Update Other Exam",
     *   tags={"OTHER_EXAM"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="other exam id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update other  exam object",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateOtherExamRequest")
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
    public function update(Request $request, $id)
    {
        $otherExam = OtherExam::find($id);
        if (!$otherExam) return ResponseBuilder::asError(404)->withMessage('exam_not_found')->build();

        $rules = [
            'name' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newExam = OtherExam::where([
            ['name', $request->name],
            ['code', $otherExam->code]
        ])->first();

        if ($newExam) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $otherExam->name = $request->name;
        $otherExam->save();

        return ResponseBuilder::success($this->toArray($otherExam));
    }
}
