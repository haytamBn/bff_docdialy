<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Speciality;
use Carbon\Carbon;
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

class SpecialitiesController extends Controller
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
     *   path="/api/backoffice/specialities/list",
     *   tags={"BACKOFFICE"},
     *   summary="Get specialities",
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
        $keyword = $request->query('keyword');
        $specialities = Speciality::orderBy($order_by, $order);
        if ($keyword) {
            $specialities->where(DB::raw("CONCAT(name_fr, ' ', name_en, ' ', name_ar)"), 'ILIKE', "%{$keyword}%");
        }
        $specialities = $specialities->paginate($offset);

        $data = array_merge($specialities->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/specialities/export-excel",
     *   tags={"BACKOFFICE"},
     *   summary="Export specialities to excel",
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
        $specialities = Speciality::query();

        if ($request->has('keyword') && $request->filled('keyword')) {
            $specialities = $specialities->where(
                DB::raw("CONCAT(name_fr, ' ', name_en, ' ', name_ar)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $specialities = $specialities
            ->orderBy('created_at', 'desc')
            ->get();

        $data = [];

        foreach ($specialities as $speciality) {
            $data[] = [
                'id' => $speciality->id,
                'name_en' => $speciality->name_en ?? '',
                'name_fr' => $speciality->name_fr ?? '',
                'name_ar' => $speciality->name_ar ?? '',
                'created_at' => $speciality->created_at,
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
        $sheet->setTitle(__('excel.specialities_sheet'));
        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);
        $excel_name = 'specialities-export.xlsx';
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
        $sheet->setCellValue('B1', __('excel.name_en'));
        $sheet->setCellValue('C1', __('excel.name_fr'));
        $sheet->setCellValue('D1', __('excel.name_ar'));
        $sheet->setCellValue('E1', __('excel.created_at_label'));

        $sheet->getStyle('A1:E1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'E1')->applyFromArray($styleArray1);
        foreach (range('A', 'E') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
    }

    public function body(Worksheet $sheet, int $i, $data)
    {
        $sheet->setCellValue('A' . $i, '' . ($data['id'] ?? ''));
        $sheet->setCellValue('B' . $i, '' . ($data['name_en'] ?? ''));
        $sheet->setCellValue('C' . $i, '' . ($data['name_fr'] ?? ''));
        $sheet->setCellValue('D' . $i, '' . ($data['name_ar'] ?? ''));
        $sheet->setCellValue('E' . $i, !empty($data['created_at']) ? $data['created_at']->format('d/m/Y H:i') : '');
        $sheet->getStyle('A' . $i . ':' . 'E' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */

    public function toArray(Speciality $speciality)
    {
        return [
            'id' => $speciality->id,
            'name_en' => $speciality->name_en,
            'name_fr' => $speciality->name_fr,
            'name_ar' => $speciality->name_ar,
            'file_name' => $speciality->file_name,
            'path' => $speciality->path
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/specialities",
     *   summary="Add specialities",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="specialities icon object",
     *         @OA\JsonContent(ref="#/components/schemas/SpecialityRequest")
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
            'name_en' => 'required|string|max:255',
            'name_fr' => 'required|string|max:255',
            'name_ar' => 'required|string|max:255',
            'path' => 'required|image|mimes:svg|max:2048', // 2MB
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withData((array)$v->errors())->build();
        }

        $speciality = new Speciality();

        if ($request->hasFile('path')) {
            $file = $request->file('path');
            $timestamp = Carbon::now()->timestamp;
            $file_name = $file->getClientOriginalName();
            $environment = app()->environment();
            $path = \Storage::putFile(
                "backoffice/uploads/specialities/{$file_name}-{$environment}-{$timestamp}",
                $file
            );
            $speciality->path = $path;
            $speciality->file_name = $file_name;
        }

        $speciality->name_en = $request->input('name_en');
        $speciality->name_fr = $request->input('name_fr');
        $speciality->name_ar = $request->input('name_ar');
        $speciality->save();

        return ResponseBuilder::asSuccess()
            ->withHttpCode(201)
            ->withMessage('speciality_created_successfully')
            ->withData($speciality->toArray())
            ->build();
    }

    public function deleteImage($id)
    {
        $speciality = Speciality::find($id);

        if (!$speciality) {
            return ResponseBuilder::asError(404)
                ->withMessage('speciality_not_found')
                ->build();
        }

        if ($speciality->path && \Storage::exists($speciality->path)) {
            \Storage::delete($speciality->path);

            $speciality->path = null;
            $speciality->file_name = null;
            $speciality->save();

            return ResponseBuilder::asSuccess()
                ->withHttpCode(200)
                ->withMessage('speciality_image_deleted_successfully')
                ->build();
        }

        return ResponseBuilder::asError(404)
            ->withMessage('image_not_found')
            ->build();
    }


    /**
     * @OA\Put(
     *   path="/api/backoffice/specialities/{id}",
     *   summary="Update a speciality",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *       name="id",
     *       in="path",
     *       required=true,
     *       description="Speciality ID",
     *       @OA\Schema(type="string")
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Speciality object",
     *         @OA\JsonContent(ref="#/components/schemas/SpecialityRequest")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     *
     * @param Request $request
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, string $id)
    {
        $speciality = Speciality::find($id);
        if (!$speciality) {
            return ResponseBuilder::asError(404)->withMessage('speciality_not_found')->build();
        }

        $rules = [
            'name_en' => 'string',
            'name_fr' => 'sometimes|required|string|max:255',
            'name_ar' => 'sometimes|required|string|max:255',
            'path' => 'nullable|image|mimes:svg|max:2048',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withData((array)$v->errors())->build();
        }

        if ($request->hasFile('path')) {
            if (\Storage::exists($speciality->path)) {
                \Storage::delete($speciality->path);
            }

            $file = $request->file('path');
            $timestamp = Carbon::now()->timestamp;
            $file_name = $file->getClientOriginalName();
            $environment = app()->environment();
            $path = \Storage::putFile(
                "backoffice/uploads/specialities/{$file_name}-{$environment}-{$timestamp}",
                $file
            );
            $speciality->path = $path;
            $speciality->file_name = $file_name;
        }

        $speciality->name_en = $request->input('name_en');
        $speciality->name_fr = $request->input('name_fr');
        $speciality->name_ar = $request->input('name_ar');
        $speciality->save();

        return ResponseBuilder::asSuccess()
            ->withMessage('speciality_updated_successfully')
            ->withData($speciality->toArray())
            ->build();
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/specialities/{id}",
     *   summary="delete speciality",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="speciality id"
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
        $speciality = Speciality::find($id);
        if (!$speciality) {
            return ResponseBuilder::asError(404)->withMessage('speciality_not_found')->build();
        }

        if (\Storage::exists($speciality->path)) {
            \Storage::delete($speciality->path);
        }
        $speciality->delete();
        return ResponseBuilder::success(['message' => 'speciality_deleted_successfully']);
    }
}

