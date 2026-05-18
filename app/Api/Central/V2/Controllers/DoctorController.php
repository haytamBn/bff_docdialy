<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\BookingActivityCount;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralDoctors;
use App\Models\Central\CentralDoctorSpecialitie;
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

class DoctorController extends Controller
{
    /**
     * Create a new DoctorController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:cabinet-list|cabinet-create|cabinet-edit|cabinet-delete',
            ['only' => ['index', 'store']]);
        $this->middleware('permission:cabinet-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:cabinet-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:cabinet-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/doctors",
     *   tags={"BACKOFFICE"},
     *   summary="Get Doctors without tenant with pagination",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $doctors = CentralDoctor::query();

        if ($request->has('name') && $request->filled('name')) {
            $doctors = $doctors->where(function ($query) use ($request) {
                $query->orWhere(DB::raw("LOWER(name)"), 'ILIKE', '%' . strtolower($request->input('name')) . '%');
            });
        }

        $doctors = $doctors->whereNull('old_tenant_id')->whereNull('tenant_id')->orderBy($order_by,
            $order)->paginate($offset);

        foreach ($doctors as $key => $doctor) {
            $doctors[$key] = $this->toArray($doctor);
        }
        $data = array_merge($doctors->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(CentralDoctor $centralDoctor)
    {
        return [
            'id' => $centralDoctor->id,
            'email' => $centralDoctor->email ?? null,
            'name' => $centralDoctor->name ?? null,
            'phone' => $centralDoctor->phone ?? null,
            'address' => $centralDoctor->address ?? null,
            'city' => $centralDoctor->city->name ?? null,
            'city_id' => $centralDoctor->city->id ?? null,
            'country_id' => $centralDoctor->country->id ?? null,
            'is_website_visible' => $centralDoctor->is_website_visible ?? null,
            'click_phone_button_count' => $centralDoctor->getClickPhoneButtonCount() ?? 0,
            'visit_doctor_page_count' => $centralDoctor->getVisitDoctorPageCount() ?? 0,
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/doctors/stats",
     *   tags={"BACKOFFICE"},
     *   summary="Get Doctors without tenant stats with pagination",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getStats(Request $request)
    {
        $doctors = CentralDoctor::query();

        if ($request->has('name') && $request->filled('name')) {
            $doctors = $doctors->where(function ($query) use ($request) {
                $query->orWhere(DB::raw('LOWER(name)'), 'ILIKE', '%' . strtolower($request->input('name')) . '%');
            });
        }
        $doctors = $doctors->whereNull('old_tenant_id')->whereNull('tenant_id');
        $doctor_ids = $doctors->pluck('id');

        $counts = BookingActivityCount::whereIn('central_doctor_id', $doctor_ids)
            ->whereIn('parameter', ['CLICK_PHONE_BUTTON', 'VISIT_DOCTOR_PAGE'])
            ->selectRaw('parameter, SUM(count) as total_count')
            ->groupBy('parameter')
            ->pluck('total_count', 'parameter');

        $phone_counts = $counts->get('CLICK_PHONE_BUTTON', 0);
        $visit_counts = $counts->get('VISIT_DOCTOR_PAGE', 0);

        return ResponseBuilder::asSuccess()->withData([
            'doctors_count' => $doctor_ids->count(),
            'phone_counts' => $phone_counts,
            'visits_counts' => $visit_counts,
        ])->build();
    }

    /**
     * Show Details of a specific Doctor
     *
     * @param  CentralDoctors  $cabinet
     */
    public function showDoctors($id)
    {
        $centralDoctor = CentralDoctor::find($id);
        if (!$centralDoctor) {
            return ResponseBuilder::asError(404)->withMessage('doctor_not_found')->build();
        }

        $doctorData = $this->toArray($centralDoctor);

        $doctorData['specialities'] = CentralDoctorSpecialitie::where('central_doctor_id', $id)
            ->get()
            ->map(function ($speciality) {
                return [
                    'speciality_id' => $speciality->speciality_id,
                ];
            });

        return ResponseBuilder::asSuccess()->withData($doctorData)->build();


    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/doctors/{id}",
     *   summary="Delete a doctor",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="doctor id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function destroy($id): Response
    {
        $centralDoctor = CentralDoctor::find($id);
        if (!$centralDoctor) {
            return ResponseBuilder::asError(404)->withMessage('doctor_not_found')->build();
        }

        if ($centralDoctor->tenant_id !== null) {
            return ResponseBuilder::asError(403)->withMessage('doctor_currently_in_use')->build();
        }

        CentralDoctorSpecialitie::where('central_doctor_id', $id)->delete();

        $centralDoctor->delete();

        return ResponseBuilder::success();
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/doctors/{id}/is_website_visible",
     *   summary="Allow a doctor to be (or not) visible in `website`",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Show/Hide = True/False",
     *         @OA\Property(property="is_website_visible", type="boolean")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function isWebsiteVisible(Request $request, $id)
    {
        $rules = [
            'is_website_visible' => 'required|boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $doctor = CentralDoctor::find($id);
        if (!$doctor) {
            return ResponseBuilder::error(404, [], ['doctor' => 'Doctor not found.']);
        }

        $doctor->update(['is_website_visible' => $request->get('is_website_visible')]);

        return ResponseBuilder::success();
    }

    public function update(Request $request, $id): Response
    {

        $centralDoctor = CentralDoctor::find($id);
        if (!$centralDoctor) {
            return ResponseBuilder::asError(404)->withMessage('doctor_not_found')->build();
        }

        $rules = [
            'name' => 'string|nullable',
            'email' => 'string|email|nullable',
            'phone' => 'string|nullable',
            'address' => 'string|nullable',
            'specialities' => 'array|nullable',
            'specialities.*' => 'integer|exists:specialities,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $centralDoctor->update($request->only(['name', 'email', 'phone', 'address']));

        if ($request->has('speciality')) {
            $specialityIds = $request->input('speciality');
            CentralDoctorSpecialitie::where('central_doctor_id', $id)->delete();
            foreach ($specialityIds as $specialityId) {
                CentralDoctorSpecialitie::create([
                    'central_doctor_id' => $id,
                    'speciality_id' => $specialityId,
                ]);
            }
        }
        return ResponseBuilder::success($this->toArray($centralDoctor));
    }
    /**
 *
 * @OA\Get(
 *   path="/api/backoffice/doctors/export",
 *   tags={"BACKOFFICE"},
 *   summary="Export doctors without tenant to excel",
 *   @OA\Response(response=200, description="successful operation"),
 *   @OA\Response(response=400, description="Validation errors"),
 *   @OA\Response(response=401, description="Unauthenticated"),
 *   @OA\Response(response=403, description="Forbidden"),
 *   security={{"bearerAuth":{}}}
 *
 * )
 */
public function exportExcel(Request $request)
{
    $order_by = $request->query('order_by', 'created_at');
    $order = $request->query('order', 'desc');

    App::setLocale('fr');

    $doctors = CentralDoctor::query()->with(['city', 'country', 'specialities']);

    if ($request->has('name') && $request->filled('name')) {
        $doctors = $doctors->where(function ($query) use ($request) {
            $query->orWhere(DB::raw("LOWER(name)"), 'ILIKE', '%' . strtolower($request->input('name')) . '%');
        });
    }

    $data = [];

    foreach ($doctors->whereNull('old_tenant_id')->whereNull('tenant_id')->orderBy($order_by, $order)->get() as $doctor) {
        $specialityNames = $doctor->specialities
            ->pluck('name_fr')
            ->filter()
            ->implode(', ');

        $data[] = [
            'id' => $doctor->id,
            'name' => $doctor->name ?? '',
            'email' => $doctor->email ?? '',
            'phone' => $doctor->phone ?? '',
            'address' => $doctor->address ?? '',
            'city' => optional($doctor->city)->name ?? '',
            'country' => optional($doctor->country)->name ?? '',
            'speciality_name' => $specialityNames,
            'is_website_visible' => $doctor->is_website_visible ? __('excel.yes') : __('excel.no'),
            'click_phone_button_count' => $doctor->getClickPhoneButtonCount() ?? '',
            'visit_doctor_page_count' => $doctor->getVisitDoctorPageCount() ?? '',
            'created_at' => $doctor->created_at,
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
    $sheet->setTitle(__('excel.doctors_sheet'));

    $this->header($sheet, $styleArray1);

    $length = $data_length + 1;
    $j = 0;
    for ($i = 2; $i <= $length; $i++) {
        $rData = $data[$j];
        $this->body($sheet, $i, $rData);
        $j++;
    }

    $writer = new Xlsx($spreadsheet);
    $excel_name = 'doctors-export.xlsx';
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
    $sheet->setCellValue('C1', __('excel.email'));
    $sheet->setCellValue('D1', __('excel.phone'));
    $sheet->setCellValue('E1', __('excel.address'));
    $sheet->setCellValue('F1', __('excel.city'));
    $sheet->setCellValue('G1', __('excel.country'));
    $sheet->setCellValue('H1', __('excel.speciality_name'));
    $sheet->setCellValue('I1', __('excel.website_visible'));
    $sheet->setCellValue('J1', __('excel.phone_click_count'));
    $sheet->setCellValue('K1', __('excel.profile_visit_count'));
    $sheet->setCellValue('L1', __('excel.created_at_label'));

    $sheet->getStyle('A1:L1')->getAlignment()->setHorizontal('center')->setVertical('center');
    $sheet->getStyle('A1' . ':' . 'L1')->applyFromArray($styleArray1);
    foreach (range('A', 'L') as $columnID) {
        $sheet->getColumnDimension($columnID)->setAutoSize(true);
    }
}

public function body(Worksheet $sheet, int $i, $data)
{
    $sheet->setCellValue('A' . $i, '' . ($data['id'] ?? ''));
    $sheet->setCellValue('B' . $i, '' . ($data['name'] ?? ''));
    $sheet->setCellValue('C' . $i, '' . ($data['email'] ?? ''));
    $sheet->setCellValue('D' . $i, '' . ($data['phone'] ?? ''));
    $sheet->setCellValue('E' . $i, '' . ($data['address'] ?? ''));
    $sheet->setCellValue('F' . $i, '' . ($data['city'] ?? ''));
    $sheet->setCellValue('G' . $i, '' . ($data['country'] ?? ''));
    $sheet->setCellValue('H' . $i, '' . ($data['speciality_name'] ?? ''));
    $sheet->setCellValue('I' . $i, '' . ($data['is_website_visible'] ?? ''));
    $sheet->setCellValue('J' . $i, '' . ($data['click_phone_button_count'] ?? ''));
    $sheet->setCellValue('K' . $i, '' . ($data['visit_doctor_page_count'] ?? ''));
    $sheet->setCellValue('L' . $i, !empty($data['created_at']) ? Carbon::parse($data['created_at'])->format('d/m/Y H:i') : '');

    $sheet->getStyle('A' . $i . ':' . 'L' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
}
}