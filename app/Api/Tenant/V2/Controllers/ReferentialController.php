<?php

namespace App\Api\Tenant\V2\Controllers;

use App\CustomAnapath;
use App\CustomBiology;
use App\CustomCareAct;
use App\CustomEndoscopy;
use App\CustomExam;
use App\CustomMedecine;
use App\CustomParapharmacy;
use App\Http\Controllers\Controller;
use App\Models\Central\Anapath;
use App\Models\Central\Biology;
use App\Models\Central\CareAct;
use App\Models\Central\Endoscopy;
use App\Models\Central\Exam;
use App\Models\Central\Medicine;
use App\Models\Central\Organisation;
use App\Models\Central\Parapharmacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ReferentialController extends Controller
{
    /**
     *
     * @OA\Get(
     *   path="/api/tenant/organisations",
     *   tags={"REFERENTIAL"},
     *   summary="Get Organisations",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getOrganisations(Request $request)
    {
        if ($request->query('country_id')) {

            $organisations = Organisation::where([
                [
                    "country_id", $request->query('country_id')
                ],
            ])->orderBy('created_at', 'desc')->get();
        } else {
            $organisations = Organisation::all();
        }
        $organisations = $organisations->map(function ($item, $key) {
            return $this->orgToArray($item);
        });
        return ResponseBuilder::success($organisations);
    }

    /**
     * Transform an Organisation object into an array.
     *
     * @param Request $request
     * @return array
     */
    public function orgToArray(Organisation $organisation)
    {
        return [
            'id' => $organisation->id,
            'name' => $organisation->name,
            'description' => $organisation->description,
        ];
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function examtoArray($exam)
    {
        return [
            'id' => $exam->id,
            'name' => $exam->name,
            'code' => $exam->code,
        ];
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function careActsToArray($careAct)
    {
        return [
            'id' => $careAct->id,
            'name' => $careAct->name,
            'code' => $careAct->code,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/exams",
     *   tags={"REFERENTIAL"},
     *   summary="Get Exams",
     *     @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         required=false,
     *         description="offset",
     *         example=10
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="page",
     *         example=1
     *     ),
     *     @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         required=false,
     *         description="order_by",
     *          example="name"
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         required=false,
     *         description="order",
     *         example="asc"
     *     ),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         required=false,
     *         description="keyword",
     *         example="CBU"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getExams(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        if ($request->has('keyword')) {
            $exams = Exam::where(
                'name',
                'ILIKE',
                 $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
            $customExams = CustomExam::where(
                'name',
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
        } else {
            $exams = Exam::orderBy($order_by, $order)->get();
            $customExams = CustomExam::orderBy($order_by, $order)->get();
        }
        $listExams = [];
        foreach ($customExams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }
        foreach ($exams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }

        $exams = $this->paginate($listExams, $offset, $page);

        $data = array_merge($exams->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/anapaths",
     *   tags={"REFERENTIAL"},
     *   summary="Get Anapaths",
     *     @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         required=false,
     *         description="offset",
     *         example=10
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="page",
     *         example=1
     *     ),
     *     @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         required=false,
     *         description="order_by",
     *          example="name"
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         required=false,
     *         description="order",
     *         example="asc"
     *     ),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         required=false,
     *         description="keyword",
     *         example="CBU"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getAnapaths(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        if ($request->has('keyword')) {
            $anapathExams = Anapath::where(
                'name',
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
            $customAnapathExams = CustomAnapath::where(
                'name',
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
        } else {
            $anapathExams = Anapath::orderBy($order_by, $order)->get();
            $customAnapathExams = CustomAnapath::orderBy($order_by, $order)->get();
        }
        $listExams = [];
        foreach ($customAnapathExams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }
        foreach ($anapathExams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }

        $exams = $this->paginate($listExams, $offset, $page);

        $data = array_merge($exams->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/biologies",
     *   tags={"REFERENTIAL"},
     *   summary="Get Biologies",
     *     @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         required=false,
     *         description="offset",
     *         example=10
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="page",
     *         example=1
     *     ),
     *     @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         required=false,
     *         description="order_by",
     *          example="name"
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         required=false,
     *         description="order",
     *         example="asc"
     *     ),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         required=false,
     *         description="keyword",
     *         example="CBU"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getBiologies(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        if ($request->has('keyword')) {
            $biologyExams = Biology::where(
                'name',
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
            $customBiologyExams = CustomBiology::where(
                'name',
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
        } else {
            $biologyExams = Biology::orderBy($order_by, $order)->get();
            $customBiologyExams = CustomBiology::orderBy($order_by, $order)->get();
        }
        $listExams = [];
        foreach ($customBiologyExams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }
        foreach ($biologyExams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }

        $exams = $this->paginate($listExams, $offset, $page);

        $data = array_merge($exams->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/endoscopies",
     *   tags={"REFERENTIAL"},
     *   summary="Get Endoscopies",
     *     @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         required=false,
     *         description="offset",
     *         example=10
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="page",
     *         example=1
     *     ),
     *     @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         required=false,
     *         description="order_by",
     *          example="name"
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         required=false,
     *         description="order",
     *         example="asc"
     *     ),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         required=false,
     *         description="keyword",
     *         example="CBU"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getEndoscopies(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        if ($request->has('keyword')) {
            $endoscopyExams = Endoscopy::where(
                'name',
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
            $customEndoscopyExams = CustomEndoscopy::where(
                'name',
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
        } else {
            $endoscopyExams = Biology::orderBy($order_by, $order)->get();
            $customEndoscopyExams = CustomBiology::orderBy($order_by, $order)->get();
        }
        $listExams = [];
        foreach ($customEndoscopyExams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }
        foreach ($endoscopyExams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }

        $exams = $this->paginate($listExams, $offset, $page);

        $data = array_merge($exams->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/parapharmacies",
     *   tags={"REFERENTIAL"},
     *   summary="Get Parapharmacies",
     *     @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         required=false,
     *         description="offset",
     *         example=10
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="page",
     *         example=1
     *     ),
     *     @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         required=false,
     *         description="order_by",
     *          example="name"
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         required=false,
     *         description="order",
     *         example="asc"
     *     ),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         required=false,
     *         description="keyword",
     *         example="CBU"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getParapharmacies(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        if ($request->has('keyword')) {
            $parapharmacyExams = Parapharmacy::where(
                'name',
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
            $customParapharmacyExams = CustomParapharmacy::where(
                'name',
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
        } else {
            $parapharmacyExams = Parapharmacy::orderBy($order_by, $order)->get();
            $customParapharmacyExams = CustomParapharmacy::orderBy($order_by, $order)->get();
        }
        $listExams = [];
        foreach ($customParapharmacyExams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }
        foreach ($parapharmacyExams as $exam) {
            $listExams[] = $this->examtoArray($exam);
        }

        $exams = $this->paginate($listExams, $offset, $page);

        $data = array_merge($exams->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function medecinetoArray($medicine)
    {
        return [
            'id' => $medicine->id,
            'name' => $medicine->name,
            'dosage' => $medicine->dosage ?: '',
            'dci' => $medicine->dci ?: '',
            'pg' => $medicine->pg ?: '',
            'unit' => $medicine->unit ?: '',
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/medecines",
     *   tags={"REFERENTIAL"},
     *   summary="Get Medicines",
     *     @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         required=false,
     *         description="offset",
     *         example=10
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="page",
     *         example=1
     *     ),
     *     @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         required=false,
     *         description="order_by",
     *          example="name"
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         required=false,
     *         description="order",
     *         example="asc"
     *     ),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         required=false,
     *         description="keyword",
     *         example="paracetamol"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getMedicines(Request $request): \Symfony\Component\HttpFoundation\Response
    {

        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        if ($request->has('keyword')) {
            $medecines = Medicine::where(function ($query) use ($request) {
                $query->where('name', 'ILIKE', $request->keyword . "%")
                    ->orWhere('dci', 'ILIKE', $request->keyword . "%");
            })->orderBy($order_by, $order)->get();
            $customMedecines = CustomMedecine::where(function ($query) use ($request) {
                $query->where('name', 'ILIKE', $request->keyword . "%")
                    ->orWhere('dci', 'ILIKE', $request->keyword . "%");
            })->orderBy($order_by, $order)->get();
        } else {
            $medecines = Medicine::orderBy($order_by, $order)->get();
            $customMedecines = CustomMedecine::orderBy($order_by, $order)->get();
        }
        $listMedicines = [];
        foreach ($customMedecines as $medecine) {
            $listMedicines[] = $this->medecinetoArray($medecine);
        }
        foreach ($medecines as $medecine) {
            $listMedicines[] = $this->medecinetoArray($medecine);
        }
        $medecines = $this->paginate($listMedicines, $offset, $page);

        $data = array_merge($medecines->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/care-acts",
     *   tags={"REFERENTIAL"},
     *   summary="Get care acts",
     *     @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         required=false,
     *         description="offset",
     *         example=10
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="page",
     *         example=1
     *     ),
     *     @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         required=false,
     *         description="order_by",
     *         example="name"
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         required=false,
     *         description="order",
     *         example="asc"
     *     ),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         required=false,
     *         description="keyword",
     *         example="paracetamol"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getCareActs(Request $request): \Symfony\Component\HttpFoundation\Response
    {

        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        if ($request->has('keyword')) {
            $careActs = CareAct::where(
                DB::raw("CONCAT(name, ' ', dci)"),
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
            $customCareActs = CustomCareAct::where(
                DB::raw("CONCAT(name, ' ', dci)"),
                'ILIKE',
                $request->keyword . "%"
            )->orderBy($order_by, $order)->get();
        } else {
            $careActs = CareAct::orderBy($order_by, $order)->get();
            $customCareActs = CustomCareAct::orderBy($order_by, $order)->get();
        }
        $listCareActs = [];
        foreach ($customCareActs as $customCareAct) {
            $listCareActs[] = $this->careActsToArray($customCareAct);
        }
        foreach ($careActs as $careAct) {
            $listCareActs[] = $this->careActsToArray($careAct);
        }
        $careActs = $this->paginate($listCareActs, $offset, $page);

        $data = array_merge($careActs->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
}
