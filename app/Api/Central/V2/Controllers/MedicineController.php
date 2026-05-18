<?php

namespace App\Api\Central\V2\Controllers;

use App\Exports\ExportMedicines;
use App\Http\Controllers\Controller;
use App\Imports\ImportMedicines;
use App\Models\Central\Medicine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MedicineController extends Controller
{

    /**
     * Create a new MedicineController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:repositories-list|repositories-create|repositories-edit|repositories-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:repositories-create', ['only' => ['create', 'store', 'import', 'export']]);
        $this->middleware('permission:repositories-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:repositories-delete', ['only' => ['destroy']]);
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Medicine $medicine)
    {
        return [
            'id' => $medicine->id,
            'name' => $medicine->name,
            'dosage' => $medicine->dosage,
            'dci' => $medicine->dci,
            'pg' => $medicine->pg,
            'unit' => $medicine->unit,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/medicines",
     *   tags={"BACKOFFICE"},
     *   summary="Get Medicines",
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
        $exams = Medicine::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $exams = $exams->where(
                DB::raw("CONCAT(name, ' ', dci)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $exams = $exams->paginate($offset);
        $data = array_merge($exams->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/medicines/export-excel",
     *   tags={"BACKOFFICE"},
     *   summary="Export medicines to excel",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}
     *
     * )
     */
    public function exportExcel(Request $request): Response
    {
        App::setLocale('fr');
        $medicines = Medicine::query();

        if ($request->has('keyword') && $request->filled('keyword')) {
            $medicines = $medicines->where(
                DB::raw("CONCAT(name, ' ', dci)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $medicines = $medicines
            ->orderBy('created_at', 'desc')
            ->get();

        $data = [];

        foreach ($medicines as $medicine) {
            $data[] = [
                'id' => $medicine->id,
                'name' => $medicine->name ?? '',
                'dosage' => $medicine->dosage ?? '',
                'dci' => $medicine->dci ?? '',
                'pg' => $medicine->pg ?? '',
                'unit' => $medicine->unit ?? '',
                'created_at' => $medicine->created_at,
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
        $sheet->setTitle(__('excel.medicines_sheet'));
        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);
        $excel_name = 'medicines-export.xlsx';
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
        $sheet->setCellValue('C1', __('excel.dosage'));
        $sheet->setCellValue('D1', __('excel.dci'));
        $sheet->setCellValue('E1', __('excel.pg'));
        $sheet->setCellValue('F1', __('excel.unit'));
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
        $sheet->setCellValue('C' . $i, '' . ($data['dosage'] ?? ''));
        $sheet->setCellValue('D' . $i, '' . ($data['dci'] ?? ''));
        $sheet->setCellValue('E' . $i, '' . ($data['pg'] ?? ''));
        $sheet->setCellValue('F' . $i, '' . ($data['unit'] ?? ''));
        $sheet->setCellValue('G' . $i, !empty($data['created_at']) ? $data['created_at']->format('d/m/Y H:i') : '');

        $sheet->getStyle('A' . $i . ':' . 'G' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }

    /**
     * @OA\Schema(
     *     schema="ImportMedicineRequest",
     *     type="object",
     *     title="Import medicine Request",
     *     required={"file"},
     *     properties={
     *         @OA\Property(property="file", type="file"),
     *     }
     * )
     * @OA\Post(
     *   path="/api/backoffice/medicines/import",
     *   summary="Import medicines",
     *   description="Import medicines",
     *   tags={"BACKOFFICE"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Import medicines   object",
     *         @OA\JsonContent(ref="#/components/schemas/ImportMedicineRequest")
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
            Excel::import(new ImportMedicines(), request()->file('file'));
            return ResponseBuilder::success([]);
        } catch (\Throwable $e) {

            return ResponseBuilder::asError(400)->withMessage($e->getMessage())->build();
        }
    }


    public function export()
    {

        $path = 'medicines.xlsx';
        Excel::store(new ExportMedicines(), $path);


        $url = Storage::temporaryUrl(
            $path,
            now()->addMinutes(5),
            ['ResponseContentType' => 'application/octet-stream']
        );


        return ResponseBuilder::success([
            'file' => $url
        ]);
    }




    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/medicines",
     *   summary="Add Medicine",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Medicine object",
     *         @OA\JsonContent(ref="#/components/schemas/MedicineRequest")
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
            'dosage' => 'string',
            'dci' => 'string',
            'pg' => 'string',
            'unit' => 'string',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $medicine = Medicine::where([
            ['name', $request->name],
            ['dci', $request->dci],
            ['dosage', $request->dosage],
            ['pg', $request->pg],
        ])->first();

        if ($medicine) {
            return ResponseBuilder::asError(422)->withMessage('row already exists')->build();
        }
        $medicine = new Medicine($request->all());

        $medicine->save();

        return ResponseBuilder::success($this->toArray($medicine));
    }


    /**
     * @OA\Patch(
     *   path="/api/backoffice/medicines/{id}",
     *   summary="Update Medicine",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Medicine id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="medicine object",
     *         @OA\JsonContent(ref="#/components/schemas/MedicineRequest")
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
        $medicine = Medicine::find($id);
        if (!$medicine) return ResponseBuilder::asError(404)->withMessage('Medicine not found')->build();

        $rules = [
            'name' => 'string',
            'dosage' => 'string',
            'dci' => 'string',
            'pg' => 'string',
            'unit' => 'string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newMedicine = Medicine::where([
            ['name', $request->name],
            ['dci', $request->dci],
            ['dosage', $request->dosage],
            ['pg', $request->pg],
            ['unit', $request->unit],
        ])->first();

        if ($newMedicine) {
            return ResponseBuilder::asError(422)->withMessage('row already exists')->build();
        }
        $medicine->update($request->all());
        $medicine->save();

        return ResponseBuilder::success($this->toArray($medicine));
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/medicines/{id}",
     *   summary="delete medicine",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="medicine id"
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
        $medicine = Medicine::find($id);
        if (!$medicine) {
            return ResponseBuilder::asError(404)->withMessage('medicine not found')->build();
        }

        if ($medicine->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('medicine deleted successfully')->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('an Error happened while deleting the medicine.')->build();
        }
    }
}
