<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CareAct;
use App\Models\Central\Speciality;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class CareActController extends Controller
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
    public function toArray(CareAct $careAct)
    {
        $s=Speciality::find($careAct->speciality_id);
        return [
            'id' => $careAct->id,
            'name' => $careAct->name,
            'code' => $careAct->code,
            'name_en' => $careAct->name_en,
            'name_ar'=> $careAct->name_ar,
            'speciality_id'=> $careAct->speciality_id,
            'speciality_name' => $s?$s->name_fr:''
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/care-acts",
     *   tags={"BACKOFFICE"},
     *   summary="Get Care Acts",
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
        $careActs = CareAct::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $careActs = $careActs->where(
                DB::raw("CONCAT(name, ' ', name_ar, ' ', name_en)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }
        
        if ($request->has('speciality_id') && $request->filled('speciality_id')) {
             $careActs = $careActs->where('speciality_id', $request->speciality_id);
        }

        $list_care_acts = $careActs->paginate($offset);
        foreach($list_care_acts as $key=>$s){
            $list_care_acts[$key]=$this->toArray($s);
        }

        $data = array_merge($list_care_acts->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/care-acts/export-excel",
     *   tags={"BACKOFFICE"},
     *   summary="Export care acts to excel",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function exportExcel(Request $request): Response
    {
        App::setLocale('fr');
        $careActs = CareAct::query()->with(['speciality']);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $careActs = $careActs->where(
                DB::raw("CONCAT(name, ' ', name_ar, ' ', name_en)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('speciality_id') && $request->filled('speciality_id')) {
            $careActs = $careActs->where('speciality_id', $request->speciality_id);
        }

        $careActs = $careActs
            ->orderBy('created_at', 'desc')
            ->get();

        $data = [];

        foreach ($careActs as $careAct) {
            $data[] = [
                'id' => $careAct->id,
                'name' => $careAct->name ?? '',
                'code' => $careAct->code ?? '',
                'name_en' => $careAct->name_en ?? '',
                'name_ar' => $careAct->name_ar ?? '',
                'speciality_name' => optional($careAct->speciality)->name_fr ?? '',
                'created_at' => $careAct->created_at,
            ];
        }

        if (count($data) != 0) {
            $path = $this->excel_generator($data);
            return ResponseBuilder::success(['url' => $path]);
        }

        return ResponseBuilder::success(['url' => $data]);
    }

    public function excel_generator($data)
    {
        $styleArray1 = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ],
            'font' => [
                'bold' => true
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'D9D9D9'
                ]
            ]
        ];

        $data_length = count($data);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('excel.care_acts_sheet'));

        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);

        $excel_name = 'care-acts-export.xlsx';
        $filePath = "exports/{$excel_name}";
        $tempDirectory = storage_path("app/temp");
        $tempFilePath = "{$tempDirectory}/{$excel_name}";

        if (!file_exists($tempDirectory)) {
            mkdir($tempDirectory, 0755, true);
        }

        $writer->save($tempFilePath);
        Storage::disk('scaleway')->put($filePath, file_get_contents($tempFilePath));
        unlink($tempFilePath);

        return Storage::temporaryUrl($filePath, now()->addSeconds(3600));
    }

    public function header(Worksheet $sheet, array $styleArray1)
    {
        $sheet->setCellValue('A1', __('excel.id'));
        $sheet->setCellValue('B1', __('excel.name'));
        $sheet->setCellValue('C1', __('excel.code'));
        $sheet->setCellValue('D1', __('excel.name_en'));
        $sheet->setCellValue('E1', __('excel.name_ar'));
        $sheet->setCellValue('F1', __('excel.speciality_name'));
        $sheet->setCellValue('G1', __('excel.created_at_label'));

        $sheet->getStyle('A1:G1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'G1')->applyFromArray($styleArray1);
        foreach (range('A', 'G') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
    }

    public function body(Worksheet $sheet, int $i, $data)
    {
        $sheet->setCellValue('A' . $i, '' . ($data['id'] ?? ''));
        $sheet->setCellValue('B' . $i, '' . ($data['name'] ?? ''));
        $sheet->setCellValue('C' . $i, '' . ($data['code'] ?? ''));
        $sheet->setCellValue('D' . $i, '' . ($data['name_en'] ?? ''));
        $sheet->setCellValue('E' . $i, '' . ($data['name_ar'] ?? ''));
        $sheet->setCellValue('F' . $i, '' . ($data['speciality_name'] ?? ''));
        $sheet->setCellValue('G' . $i, $data['created_at'] ? $data['created_at']->format('d/m/Y H:i') : '');

        $sheet->getStyle('A' . $i . ':' . 'G' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }
    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/care-acts",
     *   summary="Add Care acts",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Care acts object",
     *         @OA\JsonContent(ref="#/components/schemas/CareActRequest")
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
            'name_en' => 'required|string',
            'name_ar'=> 'required|string',
            'speciality_id'=> 'required|integer|exists:specialities,id'
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $careAct = CareAct::where([
            ['name', $request->name],
            ['name_en', $request->name_en],
            ['name_ar', $request->name_ar],
            ['speciality_id', $request->speciality_id]
           
        ])->first();

        if ($careAct) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $careAct = new CareAct($request->all());

        $careAct->save();

        return ResponseBuilder::success($this->toArray($careAct));
    }


    /**
     * @OA\Patch(
     *   path="/api/backoffice/care-acts/{id}",
     *   summary="Update Care Acts",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="care and acts id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="care and acts object",
     *         @OA\JsonContent(ref="#/components/schemas/CareActRequest")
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
        $careActs = CareAct::find($id);
        if (!$careActs) return ResponseBuilder::asError(404)->withMessage('careacts_not_found')->build();

        $rules = [
            'name' => 'string',
            'name_en' => 'string',
            'name_ar'=> 'string',
            'speciality_id' => 'required|integer|exists:specialities,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newCareActs = CareAct::where([
            ['name', $request->name],
            ['name_en', $request->name],
            ['name_ar', $request->name],
            ['speciality_id', $request->speciality_id]
        ])->first();

        if ($newCareActs) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $careActs->update($request->all());
        $careActs->save();

        return ResponseBuilder::success($this->toArray($careActs));
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/care-acts/{id}",
     *   summary="delete care and act",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="care and act id"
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
        $careAct = CareAct::find($id);
        if (!$careAct) {
            return ResponseBuilder::asError(404)->withMessage('care_act_not_found')->build();
        }

        if ($careAct->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('care_act_deleted_successfully')->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('an_error_happened_while_deleting_the_care_and_act.')->build();
        }
    }
}
