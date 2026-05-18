<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Parapharmacy;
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

class ParapharmacyController extends Controller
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
        $this->middleware('permission:repositories-create', ['only' => ['store']]);
        $this->middleware('permission:repositories-edit', ['only' => ['update']]);
        $this->middleware('permission:repositories-delete', ['only' => ['destroy']]);
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Parapharmacy $parapharmacy)
    {
        return [
            'id' => $parapharmacy->id,
            'name' => $parapharmacy->name,
            'code' => $parapharmacy->code,

        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/parapharmacies",
     *   tags={"BACKOFFICE"},
     *   summary="Get parapharmacy",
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
        $parapharmacies = Parapharmacy::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $parapharmacies = $parapharmacies->where(
                'name',
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $parapharmacies = $parapharmacies->paginate($offset);
        $data = array_merge($parapharmacies->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/parapharmacies/export-excel",
     *   tags={"BACKOFFICE"},
     *   summary="Export parapharmacies to excel",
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
        $parapharmacies = Parapharmacy::query();

        if ($request->has('keyword') && $request->filled('keyword')) {
            $parapharmacies = $parapharmacies->where(
                'name',
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $parapharmacies = $parapharmacies
            ->orderBy('created_at', 'desc')
            ->get();

        $data = [];

        foreach ($parapharmacies as $parapharmacy) {
            $data[] = [
                'id' => $parapharmacy->id,
                'name' => $parapharmacy->name ?? '',
                'code' => $parapharmacy->code ?? '',
                'created_at' => $parapharmacy->created_at,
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
        $sheet->setTitle(__('excel.parapharmacies_sheet'));
        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);
        $excel_name = 'parapharmacies-export.xlsx';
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
        $sheet->setCellValue('D1', __('excel.created_at_label'));

        $sheet->getStyle('A1:D1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'D1')->applyFromArray($styleArray1);
        foreach (range('A', 'D') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
    }

    public function body(Worksheet $sheet, int $i, $data)
    {
        $sheet->setCellValue('A' . $i, '' . ($data['id'] ?? ''));
        $sheet->setCellValue('B' . $i, '' . ($data['name'] ?? ''));
        $sheet->setCellValue('C' . $i, '' . ($data['code'] ?? ''));
        $sheet->setCellValue('D' . $i, !empty($data['created_at']) ? $data['created_at']->format('d/m/Y H:i') : '');
        $sheet->getStyle('A' . $i . ':' . 'D' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/parapharmacies",
     *   summary="Add parapharmacies",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="parapharmacy object",
     *         @OA\JsonContent(ref="#/components/schemas/ParapharmacyRequest")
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


        $parapharmacy = Parapharmacy::where([
            ['name', $request->name],
            ['code', $request->code],
           
        ])->first();

        if ($parapharmacy) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $parapharmacy = new Parapharmacy($request->all());

        $parapharmacy->save();

        return ResponseBuilder::success($this->toArray($parapharmacy));
    }


    /**
     * @OA\Patch(
     *   path="/api/backoffice/parapharmacies/{id}",
     *   summary="Update parapharmacies",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Parapharmacy id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Parapharmacy object",
     *         @OA\JsonContent(ref="#/components/schemas/ParapharmacyRequest")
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
        $parapharmacy = Parapharmacy::find($id);
        if (!$parapharmacy) return ResponseBuilder::asError(404)->withMessage('parapharmacy_not_found')->build();

        $rules = [
            'name' => 'string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newParapharmacy = Parapharmacy::where([
            ['name', $request->name],
            ['code', $request->code],
        ])->first();

        if ($newParapharmacy) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $parapharmacy->update($request->all());

        return ResponseBuilder::success($this->toArray($parapharmacy));
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/parapharmacies/{id}",
     *   summary="delete parapharmacies",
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
        $parapharmacy = Parapharmacy::find($id);
        if (!$parapharmacy) {
            return ResponseBuilder::asError(404)->withMessage('Parapharmacy_found')->build();
        }

        if ($parapharmacy->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('Parapharmacy_deleted_successfully')->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('an_error_happened_while_deleting_Parapharmacy.')->build();
        }
    }
}
