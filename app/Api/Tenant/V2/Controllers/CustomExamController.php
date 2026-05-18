<?php

namespace App\Api\Tenant\V2\Controllers;

use App\CustomExam;
use App\Http\Controllers\Controller;
use App\Models\Central\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CustomExamController extends Controller
{

    /**
     * Create a new ExamController instance.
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
    public function toArray($exam)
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
     *   path="/api/tenant/custom/exams",
     *   tags={"CUSTOM_EXAM"},
     *   summary="Get Custom Exams",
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
        $customExams = CustomExam::orderBy($order_by, $order);
        $exams = Exam::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $customExams = $customExams->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );

            $exams = $exams->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );
        }

        $custom_exams = $customExams->paginate($offset, ['*'], 'page', $page);
        $exams = $exams->paginate($offset, ['*'], 'page', $page);

        $listCustomExams = [];
        $listExams = [];

        foreach($exams as $key => $exam) {
            $listExams[$key] = $this->toArray($exam);
            $listExams[$key]['id_order']  = $exam['id']."-central";
            $listExams[$key]['source']  = 'central';
        }
        foreach($custom_exams as $key => $custom_exam) {
            $listCustomExams[$key] = $this->toArray($custom_exam);
            $listCustomExams[$key]['id_order']  = $custom_exam['id']."-tenant";
            $listCustomExams[$key]['source']  = 'tenant';
        }

        $allExams = array_merge($listCustomExams, $listExams);
        $data = $this->arrayToPaginate($allExams, $exams, $custom_exams, $order_by, $order, $offset);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }






    /**
     *
     * @OA\Post(
     *   path="/api/tenant/custom/exams",
     *   summary="Add Custom Exam",
     *   tags={"CUSTOM_EXAM"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Custom Exam object",
     *         @OA\JsonContent(ref="#/components/schemas/CustomExamRequest")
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
            $customExam = CustomExam::where([
                ['name', $request->name],
                ['code', $request->code]
            ])->first();
        } else {
            $customExam = CustomExam::where([
                ['name', $request->name]
            ])->first();
        }


        if ($customExam) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $customExam = new CustomExam($request->all());

        $customExam->save();

        return ResponseBuilder::success($this->toArray($customExam));
    }


    /**
     * @OA\Schema(
     *     schema="UpdateCustomExamRequest",
     *     type="object",
     *     title="update Custom Exam Request",
     *     required={"name"},
     *     properties={
     *         @OA\Property(property="name", type="string")
     *     }
     * )
     * @OA\Patch(
     *   path="/api/tenant/custom/exams/{id}",
     *   summary="Update Custom Exam",
     *   tags={"CUSTOM_EXAM"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="custom exam id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update custom  exam object",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateCustomExamRequest")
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
        $customExam = CustomExam::find($id);
        if (!$customExam) return ResponseBuilder::asError(404)->withMessage('exam_not_found')->build();

        $rules = [
            'name' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newExam = CustomExam::where([
            ['name', $request->name],
            ['code', $customExam->code]
        ])->first();

        if ($newExam) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $customExam->name = $request->name;
        $customExam->save();

        return ResponseBuilder::success($this->toArray($customExam));
    }
}
