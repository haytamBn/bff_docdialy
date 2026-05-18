<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\DoctorRecommendation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DoctorRecommendationController extends Controller
{
    /**
     * Create a new InvoiceController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:recommendations-list|recommendations-create|recommendations-edit|recommendations-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:recommendations-create', ['only' => ['store']]);
        $this->middleware('permission:recommendations-edit', ['only' => ['update']]);
        $this->middleware('permission:recommendations-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/recommended-doctors",
     *   tags={"BACKOFFICE"},
     *   summary="Get recommended doctors",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function index(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $recommended_doctors = DoctorRecommendation::query();

        if ($request->filled('keyword')) {
            $recommended_doctors = $recommended_doctors->where(
                DB::raw("CONCAT(first_name, ' ', last_name)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->filled('speciality_id')) {
            $recommended_doctors = $recommended_doctors->where('speciality_id', $request->speciality_id);
        }

        if ($request->filled('country_id')) {
            $recommended_doctors = $recommended_doctors->where('country_id', $request->country_id);
        }

        if ($request->filled('city_id')) {
            $recommended_doctors = $recommended_doctors->where('city_id', $request->city_id);
        }

        if ($request->filled('source')) {
            $recommended_doctors = $recommended_doctors->where('source', $request->source);
        }

        if ($request->filled('start_date')) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->startOfDay();
            $recommended_doctors = $recommended_doctors->where('created_at', '>=', $start_date);
        }

        if ($request->filled('end_date')) {
            $end_date = Carbon::createFromTimestamp($request->end_date)->endOfDay();
            $recommended_doctors = $recommended_doctors->where('created_at', '<=', $end_date);
        }

        $list_recommended_doctors = $recommended_doctors
            ->orderBy($order_by, $order)
            ->paginate($offset, ['*'], 'page', $page);
        foreach ($list_recommended_doctors as $key => $recommended_doctor) {
            $list_recommended_doctors[$key] = $recommended_doctor->toArray();
        }

        $data = array_merge($list_recommended_doctors->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
    /**
 *
 * @OA\Get(
 *   path="/api/backoffice/recommended-doctors/export",
 *   tags={"BACKOFFICE"},
 *   summary="Export recommended doctors to excel",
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
    $order_by = $request->query('order_by', 'created_at');
    $order = $request->query('order', 'desc');

    App::setLocale('fr');

    $recommended_doctors = DoctorRecommendation::query()->with(['city', 'country', 'speciality']);

    if ($request->filled('keyword')) {
        $recommended_doctors = $recommended_doctors->where(
            DB::raw("CONCAT(first_name, ' ', last_name)"),
            'ILIKE',
            "%" . $request->keyword . "%"
        );
    }

    if ($request->filled('speciality_id')) {
        $recommended_doctors = $recommended_doctors->where('speciality_id', $request->speciality_id);
    }

    if ($request->filled('country_id')) {
        $recommended_doctors = $recommended_doctors->where('country_id', $request->country_id);
    }

    if ($request->filled('city_id')) {
        $recommended_doctors = $recommended_doctors->where('city_id', $request->city_id);
    }

    if ($request->filled('source')) {
        $recommended_doctors = $recommended_doctors->where('source', $request->source);
    }

    if ($request->filled('start_date')) {
        $start_date = Carbon::createFromTimestamp($request->start_date)->startOfDay();
        $recommended_doctors = $recommended_doctors->where('created_at', '>=', $start_date);
    }

    if ($request->filled('end_date')) {
        $end_date = Carbon::createFromTimestamp($request->end_date)->endOfDay();
        $recommended_doctors = $recommended_doctors->where('created_at', '<=', $end_date);
    }

    $listRecommendedDoctors = [];
    foreach ($recommended_doctors->orderBy($order_by, $order)->get() as $doctor) {
        $listRecommendedDoctors[] = [
            'id' => $doctor->id,
            'first_name' => $doctor->first_name ?? '',
            'last_name' => $doctor->last_name ?? '',
            'full_name' => trim(($doctor->first_name ?? '') . ' ' . ($doctor->last_name ?? '')),
            'email' => $doctor->email ?? '',
            'mobile' => $doctor->mobile ?? '',
            'country' => optional($doctor->country)->name ?? '',
            'city' => optional($doctor->city)->name ?? '',
            'speciality_name' => optional($doctor->speciality)->name_fr ?? '',
            'source' => $doctor->source ?? '',
            'created_at' => $doctor->created_at,
        ];
    }

    $data = $listRecommendedDoctors;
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
    $sheet->setTitle(__('excel.recommended_doctors_sheet'));
    $this->header($sheet, $styleArray1);

    $length = $data_length + 1;
    $j = 0;
    for ($i = 2; $i <= $length; $i++) {
        $rData = $data[$j];
        $this->body($sheet, $i, $rData);
        $j++;
    }

    $writer = new Xlsx($spreadsheet);
    $excel_name = 'recommended-doctors-export.xlsx';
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
    $sheet->setCellValue('B1', __('excel.first_name'));
    $sheet->setCellValue('C1', __('excel.last_name'));
    $sheet->setCellValue('D1', __('excel.full_name'));
    $sheet->setCellValue('E1', __('excel.email'));
    $sheet->setCellValue('F1', __('excel.mobile'));
    $sheet->setCellValue('G1', __('excel.country'));
    $sheet->setCellValue('H1', __('excel.city'));
    $sheet->setCellValue('I1', __('excel.speciality_name'));
    $sheet->setCellValue('J1', __('excel.source'));
    $sheet->setCellValue('K1', __('excel.created_at_label'));

    $sheet->getStyle('A1:K1')->getAlignment()->setHorizontal('center')->setVertical('center');
    $sheet->getStyle('A1' . ':' . 'K1')->applyFromArray($styleArray1);
    foreach (range('A', 'K') as $columnID) {
        $sheet->getColumnDimension($columnID)->setAutoSize(true);
    }
}

public function body(Worksheet $sheet, int $i, $data)
{
    $sheet->setCellValue('A' . $i, '' . ($data['id'] ?? ''));
    $sheet->setCellValue('B' . $i, '' . ($data['first_name'] ?? ''));
    $sheet->setCellValue('C' . $i, '' . ($data['last_name'] ?? ''));
    $sheet->setCellValue('D' . $i, '' . ($data['full_name'] ?? ''));
    $sheet->setCellValue('E' . $i, '' . ($data['email'] ?? ''));
    $sheet->setCellValue('F' . $i, '' . ($data['mobile'] ?? ''));
    $sheet->setCellValue('G' . $i, '' . ($data['country'] ?? ''));
    $sheet->setCellValue('H' . $i, '' . ($data['city'] ?? ''));
    $sheet->setCellValue('I' . $i, '' . ($data['speciality_name'] ?? ''));
    $sheet->setCellValue('J' . $i, '' . ($data['source'] ?? ''));
    $sheet->setCellValue('K' . $i, !empty($data['created_at']) ? Carbon::parse($data['created_at'])->format('d/m/Y H:i') : '');
    $sheet->getStyle('A' . $i . ':' . 'K' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
}

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/recommended-doctors/{id}",
     *   summary="Get recommended-doctors by id",
     *   tags={"BACKOFFICE"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="recommended doctors id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function show($id): Response
    {
        $doctor_recommendation = DoctorRecommendation::find($id);
        if (!$doctor_recommendation) {
            return ResponseBuilder::asError(404)->withMessage('doctor_recommendation_not_found')->build();
        }

        return ResponseBuilder::success($doctor_recommendation->toArray());
    }

    /**
     * @OA\Put(
     *   path="/api/backoffice/recommended-doctors/{id}",
     *   summary="Update recommended-doctor",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="recommended-doctor id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="recommended-doctors object",
     *         @OA\JsonContent(ref="#/components/schemas/DoctorRecommendationRequest")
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
        $doctor_recommendation = DoctorRecommendation::find($id);
        if (!$doctor_recommendation) {
            return ResponseBuilder::asError(404)->withMessage('doctor_recommendation_not_found')->build();
        }

        $rules = [
            'first_name' => 'nullable|string|min:3',
            'last_name' => 'nullable|string|min:3',
            'email' => 'nullable|email',
            'mobile' => 'nullable',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'speciality_id' => 'nullable|exists:specialities,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $doctor_recommendation->update($request->only(['first_name', 'last_name', 'email', 'mobile', 'country_id', 'city_id', 'speciality_id']));

        return ResponseBuilder::success($doctor_recommendation->toArray());
    }

    /**
     * @OA\Delete(
     *   path="/api/backoffice/recommended-doctors/{id}",
     *   summary="delete recommended-doctors",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="recommended-doctors id"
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
        $doctor_recommendation = DoctorRecommendation::find($id);
        if (!$doctor_recommendation) {
            return ResponseBuilder::asError(404)->withMessage('doctor_recommendation_not_found')->build();
        }

        if ($doctor_recommendation->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('doctor_recommendation')->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an_error_happened_while_deleting_the_doctor_recommendation')->build();
    }
}
