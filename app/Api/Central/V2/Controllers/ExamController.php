<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Imports\ImportExams;
use App\Models\Central\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class ExamController extends Controller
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
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Exam $exam)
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
     *   path="/api/backoffice/exams",
     *   tags={"BACKOFFICE"},
     *   summary="Get Exams",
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
        $order = $request->query('order', 'desc');
        $exams = Exam::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $exams = $exams->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $exams = $exams->paginate($offset);
        $data = array_merge($exams->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }



    /**
     * @OA\Schema(
     *     schema="ImportExamsRequest",
     *     type="object",
     *     title="Import exams Request",
     *     required={"file"},
     *     properties={
     *         @OA\Property(property="file", type="file"),
     *     }
     * )
     * @OA\Post(
     *   path="/api/backoffice/exams/import",
     *   summary="Import exams",
     *   description="Import exams",
     *   tags={"BACKOFFICE"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Import exams   object",
     *         @OA\JsonContent(ref="#/components/schemas/ImportExamsRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=404, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @param Request $request
     * @return Response
     */
    public function import(Request $request)
    {
        $rules = [
            'file' => 'required|max:50000|mimes:xlsx'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        try {
            Excel::import(new ImportExams(), request()->file('file'));
            return ResponseBuilder::success([]);
        } catch (\Throwable $e) {

            return ResponseBuilder::asError(400)->withMessage($e->getMessage())->build();
        }
    }



    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/exams",
     *   summary="Add Exam",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Medicine object",
     *         @OA\JsonContent(ref="#/components/schemas/ExamRequest")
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


        $exam = Exam::where([
            ['name', $request->name],
            ['code', $request->code]
        ])->first();

        if ($exam) {
            return ResponseBuilder::asError(422)->withMessage('row already exists')->build();
        }
        $exam = new Exam($request->all());

        $exam->save();

        return ResponseBuilder::success($this->toArray($exam));
    }


    /**
     * @OA\Patch(
     *   path="/api/backoffice/exams/{id}",
     *   summary="Update Exam",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="exam id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="exam object",
     *         @OA\JsonContent(ref="#/components/schemas/ExamRequest")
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
        $exam = Exam::find($id);
        if (!$exam) return ResponseBuilder::asError(404)->withMessage('Exam not found')->build();

        $rules = [
            'name' => 'string',
            'code' => 'string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newExam = Exam::where([
            ['name', $request->name],
            ['code', $request->code]
        ])->first();

        if ($newExam) {
            return ResponseBuilder::asError(422)->withMessage('row already exists')->build();
        }
        $exam->update($request->all());
        $exam->save();

        return ResponseBuilder::success($this->toArray($exam));
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/exams/{id}",
     *   summary="delete exam",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="exam id"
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
    public function destroy($id)
    {
        $exam = Exam::find($id);
        if (!$exam) {
            return ResponseBuilder::asError(404)->withMessage('exam not found')->build();
        }

        if ($exam->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('exam deleted successfully')->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('an Error happened while deleting the exam.')->build();
        }
    }
}
