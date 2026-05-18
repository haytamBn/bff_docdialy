<?php

namespace App\Api\Central\V2\Controllers;

use App\AppointmentType;
use App\Booking;
use App\ConfigBooking;
use App\Http\Controllers\Controller;
use App\Models\Central\Blacklist;
use App\Models\Central\Cabinet;
use App\Models\Central\CentralAppointment;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralPatient;
use App\Models\Central\CentralPatientMobileAppVersion;
use App\Models\Central\CentralPatientPackUsage;
use App\Models\Central\Vote;
use App\user;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Tenancy;

class BookingController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:booking-list|booking-create|booking-edit|booking-delete',
            ['only' => ['index', 'store']]);
        $this->middleware('permission:booking-create', ['only' => ['store']]);
        $this->middleware('permission:booking-edit', ['only' => ['update', 'patch']]);
        $this->middleware('permission:booking-delete', ['only' => ['destroy']]);
    }

    /**
     * 
     * 
     * @OA\Get(
     *   path="/api/backoffice/bookings",
     *   summary="get list of website users (patients) requests",
     *   tags={"BACKOFFICE"},
     *      @OA\Parameter(
     *          name="keyword",
     *          in="query",
     *          required=false,
     *          description="search by keyword"
     *      ),
     *     @OA\Parameter(
     *           name="city_id",
     *           in="query",
     *           required=false,
     *           description="filter by city"
     *       ),
     *      @OA\Parameter(
     *            name="start_date",
     *            in="query",
     *            required=false,
     *            description="filter by created_at"
     *        ),
     *       @OA\Parameter(
     *             name="end_date",
     *             in="query",
     *             required=false,
     *             description="filter by created_at"
     *         ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * 
     * )
     */
    public function index(Request $request): Response
    {
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $users = CentralPatient::query();

        if ($request->has('keyword') && $request->filled('keyword')) {
            $users = $users->where(
                DB::raw("CONCAT(first_name,' ',last_name)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('city_id') && $request->filled('city_id')) {
            $users = $users->where('city_id', $request->city_id);
        }

        if ($request->has('start_date') && $request->filled('start_date')) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->startOfDay();
            $users = $users->where('created_at', '>=', $start_date);
        }

        if ($request->has('end_date') && $request->filled('end_date')) {
            $end_date = Carbon::createFromTimestamp($request->end_date)->endOfDay();
            $users = $users->where('created_at', '<=', $end_date);
        }

        $listUsers = $users->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);

        foreach ($listUsers as $key => $user) {
            $listUsers[$key] = $user->backofficeToArray();
        }

        $data = array_merge($listUsers->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function export(Request $request)
    {
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        App::setLocale('fr');

        $users = CentralPatient::query()->with(['city', 'blacklist']);


        if ($request->has('keyword') && $request->filled('keyword')) {
            $users = $users->where(
                DB::raw("CONCAT(first_name,' ',last_name)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('city_id') && $request->filled('city_id')) {
            $users = $users->where('city_id', $request->city_id);
        }

        if ($request->has('start_date') && $request->filled('start_date')) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->startOfDay();
            $users = $users->where('created_at', '>=', $start_date);
        }

        if ($request->has('end_date') && $request->filled('end_date')) {
            $end_date = Carbon::createFromTimestamp($request->end_date)->endOfDay();
            $users = $users->where('created_at', '<=', $end_date);
        }

        $listUsers = [];
        foreach ($users->orderBy($order_by, $order)->get() as $user) {
            $listUsers[] = $user->backofficeToArray();
        }

        $data = $listUsers;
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
        $sheet->setTitle(__('excel.bookings_sheet_title'));

        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);

        $excel_name = 'bookings.xlsx';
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
        $sheet->setCellValue('D1', __('excel.created_at_label'));
        $sheet->setCellValue('E1', __('excel.city'));
        $sheet->setCellValue('F1', __('excel.email'));
        $sheet->setCellValue('G1', __('excel.phone'));

        $sheet->getStyle('A1:G1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'G1')->applyFromArray($styleArray1);

        foreach (range('A', 'G') as $columnID) {
            $sheet->getColumnDimension($columnID)
                ->setAutoSize(true);
        }
    }

    public function body(Worksheet $sheet, int $i, $data)
    {
        $createdAtDisplay = null;
        if (!empty($data['created_at'])) {
            $createdAtDisplay = Carbon::parse($data['created_at'])
            
                ->format('d/m/Y H:i');
        }

        $sheet->setCellValue('A' . $i, '' . ($data['id'] ?? ''));
        $sheet->setCellValue('B' . $i, '' . ($data['first_name'] ?? ''));
        $sheet->setCellValue('C' . $i, '' . ($data['last_name'] ?? ''));
        $sheet->setCellValue('D' . $i, $createdAtDisplay);
        $sheet->setCellValue('E' . $i, '' . ($data['city'] ?? ''));
        $sheet->setCellValue('F' . $i, '' . ($data['email'] ?? ''));
        $sheet->setCellValueExplicit('G' . $i, (string) ($data['mobile'] ?? ''), DataType::TYPE_STRING);
        

        $sheet->getStyle('A' . $i . ':' . 'G' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }

    /**
     * 
     * 
     * @OA\Get(
     *   path="/api/backoffice/bookings-stats",
     *   summary="get count patient, rdv, feedback, packs",
     *   tags={"BACKOFFICE"},
     *      @OA\Parameter(
     *          name="keyword",
     *          in="query",
     *          required=false,
     *          description="search by keyword"
     *      ),
     *     @OA\Parameter(
     *           name="city_id",
     *           in="query",
     *           required=false,
     *           description="filter by city"
     *       ),
     *      @OA\Parameter(
     *            name="start_date",
     *            in="query",
     *            required=false,
     *            description="filter by created_at"
     *        ),
     *       @OA\Parameter(
     *             name="end_date",
     *             in="query",
     *             required=false,
     *             description="filter by created_at"
     *         ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * 
     * )
     */
    public function getStats(Request $request): Response
    {

        $users = CentralPatient::query();

        if ($request->has('keyword') && $request->filled('keyword')) {
            $users = $users->where(
                DB::raw("CONCAT(first_name,' ',last_name)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('city_id') && $request->filled('city_id')) {
            $users = $users->where('city_id', $request->city_id);
        }

        if ($request->has('start_date') && $request->filled('start_date')) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->startOfDay();
            $users = $users->where('created_at', '>=', $start_date);
        }

        if ($request->has('end_date') && $request->filled('end_date')) {
            $end_date = Carbon::createFromTimestamp($request->end_date)->endOfDay();
            $users = $users->where('created_at', '<=', $end_date);
        }

        $filtered_user_ids = $users->pluck('id');
        $data = [
            'patients_count' => $filtered_user_ids->count(),
            'appointments_count' => CentralAppointment::whereIn('central_patient_id', $filtered_user_ids)
                ->whereNotIn('status', ['canceled', 'expired'])
                ->count(),
            'votes_count' => Vote::whereIn('central_patient_id', $filtered_user_ids)->count(),
            'packs_count' => CentralPatientPackUsage::whereIn('central_patient_id', $filtered_user_ids)
                ->with('centralPatientPack')
                ->count(),
        ];
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
    /**
     * @OA\Get(
     *     path="/api/backoffice/bookings/{id}",
     *     summary="Get a specific central patient by ID",
     *     tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID of the patient"
     *     ),
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=404, description="Central patient not found"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     security={{"bearerAuth":{}}}
     * )
     */
    public function show(string $id): Response
    {
        $centralPatient = CentralPatient::with(['city', 'blacklist', 'avatarDocument'])->find($id);

        if (!$centralPatient) {
            return ResponseBuilder::asError(404)->withMessage('central_patient_not_found')->build();
        }

        $data = $centralPatient->toArray();

        $data['appointments_count'] = CentralAppointment::where('central_patient_id', $id)
            ->whereNotIn('status', ['canceled', 'expired'])
            ->count();

        $data['votes_count'] = Vote::where('central_patient_id', $id)->count();

        $data['packs'] = CentralPatientPackUsage::with('centralPatientPack')
            ->where('central_patient_id', $id)
            ->get();

        $mobileAppVersion = CentralPatientMobileAppVersion::where('central_patient_id', $id)
            ->latest('updated_at')
            ->first();

        if ($mobileAppVersion) {
            $data['mobile_app_version'] = $mobileAppVersion->mobileAppVersion->version ?? null;
            $data['mobile_app_version_created_at'] = $mobileAppVersion->created_at ? $mobileAppVersion->created_at->getTimestamp() : null;
            $data['mobile_app_version_last_opened_at'] = $mobileAppVersion->updated_at ? $mobileAppVersion->updated_at->getTimestamp() : null;
        } else {
            $data['mobile_app_version'] = null;
            $data['mobile_app_version_created_at'] = null;
            $data['mobile_app_version_last_opened_at'] = null;
        }

        $default_limit = config('packs.default_patient_storage.limit', 0.098);
        $pack_limit = $default_limit;
        $consumption = $centralPatient->storage_size;

        $central_pack_usages = $centralPatient->packUsages()
            ->with(['centralPatientPack.packObject'])
            ->where('is_active', true)
            ->get();

        foreach ($central_pack_usages as $usage) {
            $pack = $usage->centralPatientPack;
            if ($pack && $pack->packObject && $pack->packObject->object === 'STORAGE') {
                $consumption += $usage->pack_limit;
                $pack_limit += $pack->pack_limit;
            }
        }

        $data['storage_usage'] = [
            'total' => $pack_limit,
            'consumption_gb' => isa_convert_bytes_to_specified_v2($consumption, 'G', 10),
            'consumption_k' => (float) $consumption,
            'documents_count' => $centralPatient->documents() ? $centralPatient->documents()->where('type', 'medical_document')->count() : 0
        ];

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function blacklistPatient(Request $request, $id): Response
    {
        $central_patient = CentralPatient::find($id);
        if (!$central_patient) {
            return ResponseBuilder::asError(404)->withMessage('central_patient_not_found')->build();
        }

        $rules = [
            'reason' => 'nullable|string',
            'is_permanent' => 'required|boolean',
            'blacklisted_until' => 'required_if:is_permanent,false|nullable|integer|min:0',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        Blacklist::updateOrCreate(
            ['patient_uuid' => $central_patient->id],
            [
                'reason' => $request->reason ?? null,
                'blacklisted_until' => $request->blacklisted_until ? Carbon::now()->addHours((int) $request->blacklisted_until) : null,
                'is_permanent' => $request->is_permanent ?? false,
            ]
        );

        return ResponseBuilder::asSuccess(201)->withMessage('user_blacklisted')->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/cabinets/{cabinet_id}/users/{user_id}/Bookings",
     *   summary="Get booking for a user inside a cabinet",
     *   tags={"PROFILE"},
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Parameter(
     *     name="user_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the user",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function getTenantBooking($cabinet_id, $user_id, Request $request)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'day');
        $order = $request->query('order', 'asc');

        $listBookings = $tenant->run(function () use ($user_id, $page, $offset, $order_by, $order) {
            return Booking::orderByRaw("CASE day
                        WHEN 'monday' THEN 1
                        WHEN 'tuesday' THEN 2
                        WHEN 'wednesday' THEN 3
                        WHEN 'thursday' THEN 4
                        WHEN 'friday' THEN 5
                        WHEN 'saturday' THEN 6
                        WHEN 'sunday' THEN 7
                    END")
                ->orderBy($order_by, $order)
                ->where('doctor_id', $user_id)
                ->paginate($offset, ['*'], 'page', $page);
        });

        // Structure attendue : data = { data: [array], ..., order_by, order }
        $formattedData = [
            'data' => $listBookings->items(), // juste le tableau des bookings
            'current_page' => $listBookings->currentPage(),
            'per_page' => $listBookings->perPage(),
            'total' => $listBookings->total(),
            'last_page' => $listBookings->lastPage(),
            'order_by' => $order_by,
            'order' => $order,
        ];

        return ResponseBuilder::asSuccess(200)->withData($formattedData)->build();
    }

    /**
     *
     * @OA\POST(
     *   path="/api/tenant/cabinets/{cabinet_id}/users/{user_id}/Bookings",
     *   summary="post booking for a user inside a cabinet",
     *   tags={"PROFILE"},
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */

    public function storeTenantBooking(Request $request, $cabinet_id)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        return $tenant->run(function () use ($request) {
            $user = User::find($request->doctor_id);
            if (!$user || !$user->isDoctor) {
                return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
            }

            $doctorId = $user->id;

            $rules = [
                'start_time' => 'required|integer',
                'end_time' => 'required|integer',
                'day' => [
                    'required',
                    'string',
                    'in:sunday,monday,tuesday,wednesday,thursday,friday,saturday',
                    Rule::unique('bookings')->where(function ($query) use ($doctorId) {
                        return $query->where('doctor_id', $doctorId);
                    })
                ]
            ];

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return ResponseBuilder::error(422, [], $validator->errors()->messages());
            }

            $request['doctor_id'] = $doctorId;
            $booking = Booking::create($request->all());

            return ResponseBuilder::asSuccess(200)->withData($booking->toArray())->build();

        });
    }

    public function updateTenantBooking(Request $request, $id, $booking_id)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        return $tenant->run(function () use ($request, $booking_id) {
            $user = User::find($request->doctor_id);
            if (!$user || !$user->isDoctor) {
                return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
            }

            $doctorId = $user->id;

            $rules = [
                'start_time' => 'integer',
                'end_time' => 'integer',
                'day' => [
                    'required',
                    'string',
                    'in:sunday,monday,tuesday,wednesday,thursday,friday,saturday',
                    Rule::unique('bookings')->where(function ($query) use ($doctorId) {
                        return $query->where('doctor_id', $doctorId);
                    })->ignore($booking_id)
                ]
            ];

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return ResponseBuilder::error(422, [], $validator->errors()->messages());
            }

            $booking = Booking::where('id', $booking_id)
                ->where('doctor_id', $doctorId)
                ->first();

            if (!$booking) {
                return ResponseBuilder::asError(404)->withMessage('booking_not_found')->build();
            }

            $booking->update($request->all());

            return ResponseBuilder::asSuccess(200)->withData($booking->toArray())->build();
        });
    }

    //delete

    public function deleteTenantBooking(Request $request, $cabinet_id, $booking_id)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        return $tenant->run(function () use ($booking_id) {
            $booking = Booking::find($booking_id);

            if (!$booking) {
                return ResponseBuilder::asError(404)->withMessage('booking_not_found')->build();
            }

            if ($booking->delete()) {
                return ResponseBuilder::asSuccess(200)->withMessage('booking_deleted_successfully')->build();
            }

            return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_deleting_the_booking')->build();
        });
    }


    public function getSlots($id, $user_id, Request $request): Response
    {
        $type_id = $request->query('type_id');
        $data = [];

        // Step 1: Get the cabinet and its tenant
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet not found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);

        // Step 2: Run the slot fetching logic inside the tenant context
        $tenant_data = $tenant->run(function () use ($user_id, $type_id) {
            $appointment_type = $this->getAppointmentType($user_id, $type_id);

            if (!$appointment_type) {
                return [
                    'invalid' => true,
                    'data' => []
                ];
            }

            $bookings = $this->getBookings($user_id);
            $appointment_duration = $appointment_type->duration ?? 15;
            $appointment_color = $appointment_type->color ?? null;
            $all_slots = [];
            $dates = [];

            foreach ($bookings as $booking) {
                $time = $this->getAvailableSlots($booking, $appointment_duration, $type_id);

                $config_booking = ConfigBooking::where('booking_id', $booking->id)
                    ->where('appointment_type_id', $type_id)
                    ->first();

                $all_slots[] = [
                    'day' => $booking->day,
                    'booking_id' => $booking->id,
                    'slots' => $time
                ];

                if ($config_booking && $config_booking->start_date && $config_booking->end_date) {
                    $dates = [
                        'start_date' => $config_booking->start_date,
                        'end_date' => $config_booking->end_date
                    ];
                }
            }

            $responseData = array_merge(
                $dates,
                [
                    'appointment_duration' => $appointment_duration,
                    'color' => $appointment_color,
                    'data' => $all_slots
                ]
            );

            return [
                'invalid' => false,
                'data' => $responseData
            ];
        });

        // Step 3: Return the correct response depending on result
        if ($tenant_data['invalid']) {
            return ResponseBuilder::asSuccess(200)->withMessage('invalid_appointment_type')->withData($tenant_data['data'])->build();
        }

        return ResponseBuilder::asSuccess(200)->withData($tenant_data['data'])->build();
    }

    function getAppointmentType($user_id, $type_id)
    {
        return AppointmentType::query()
            ->where('id', $type_id)
            ->where('bookOnline', 1)
            ->where('isActive', 1)
            ->where('doctor_id', $user_id)
            ->first();
    }

    function getBookings($user_id)
    {
        return Booking::query()
            ->where('doctor_id', $user_id)
            ->orderByRaw("CASE day
            WHEN 'monday' THEN 1
            WHEN 'tuesday' THEN 2
            WHEN 'wednesday' THEN 3
            WHEN 'thursday' THEN 4
            WHEN 'friday' THEN 5
            WHEN 'saturday' THEN 6
            WHEN 'sunday' THEN 7
            END")
            ->get();
    }

    function getAvailableSlots($booking, $appointment_duration, $type_id): array
    {
        $start_time = Carbon::createFromTimestamp($booking->start_time);
        $end_time = Carbon::createFromTimestamp($booking->end_time);
        $period_slots = CarbonPeriod::since($start_time)->minutes($appointment_duration)->until($end_time);

        $time = [];

        foreach ($period_slots as $slot) {
            $slot_start_time = $slot->toTimeString();

            if ($end_time->toTimeString() != $slot_start_time) {
                $slot_end_time = $slot->addMinutes($appointment_duration)->subSecond()->toTimeString();
                $config_booking = ConfigBooking::where('booking_id', $booking->id)
                    ->where('appointment_type_id', $type_id)
                    ->whereBetween('time', [$slot_start_time, $slot_end_time])
                    ->first();

                $isTaken = (bool) !$config_booking;

                $time[] = [
                    'start_time' => $slot_start_time,
                    'end_time' => $slot_end_time,
                    'isTaken' => $isTaken
                ];
            }
        }

        return $time;
    }

    /**
     *
     * @OA\Post(
     *   path="/api/central/config/booking/slots/{cabinet_id}/{id}",
     *   summary="Add config booking slot (central call to tenant)",
     *   tags={"BOOKING"},
     *   @OA\Parameter(
     *         name="cabinet_id",
     *         in="path",
     *         required=true,
     *         description="cabinet id"
     *     ),
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="doctor id (tenant doctor)"
     *     ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="config booking object",
     *         @OA\JsonContent(ref="#/components/schemas/ConfigBookingRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function storeSlots($id, $user_id, Request $request)
    {
        $cabinet = Cabinet::find($id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = Tenancy::find($cabinet->tenant_id);
        $tenantResponse = $tenant->run(function () use ($user_id, $request, $cabinet) {
            $user = User::find($user_id);
            if (!$user || !$user->isDoctor) {
                return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
            }

            $rules = [
                'start_date' => 'required|numeric',
                'end_date' => 'required|numeric|gte:start_date',
                'duration' => 'nullable|integer',
                'appointment_type_id' => 'required|integer|exists:appointment_types,id',
                'slots' => 'required|array',
                'slots.*.booking_id' => 'required|integer|exists:bookings,id',
                'slots.*.times' => 'required|array',
                'slots.*.times.*' => 'required|date_format:H:i:s',
            ];

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return ResponseBuilder::error(422, [], $validator->errors()->messages());
            }

            $data = $request->except('slots');
            $slots = $request->input('slots', []);

            $configBookingsData = [];
            $existingConfigBookingIds = [];

            $appointment_type = AppointmentType::find($data['appointment_type_id']);
            if (!$appointment_type) {
                return ResponseBuilder::asError(401)->withMessage('appointment_type_not_found')->build();
            }

            $appointment_type_label = appointmentTypeLabel($appointment_type);

            foreach ($slots as $slot) {
                foreach ($slot['times'] as $time) {
                    $configBookingData = [
                        'start_date' => $data['start_date'],
                        'end_date' => $data['end_date'],
                        'appointment_type_id' => $data['appointment_type_id'],
                        'appointment_type' => $appointment_type_label,
                        'duration' => $appointment_type->duration ?? 15,
                        'booking_id' => $slot['booking_id'],
                        'time' => $time,
                    ];

                    $configBookingExists = ConfigBooking::where($configBookingData)->first();
                    if (!$configBookingExists) {
                        $configBookingsData[] = array_merge($configBookingData, [
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now()
                        ]);
                    } else {
                        $existingConfigBookingIds[] = $configBookingExists->id;
                    }
                }
            }

            ConfigBooking::where('appointment_type_id', $data['appointment_type_id'])
                ->whereNotIn('id', $existingConfigBookingIds)
                ->whereHas('booking', function ($query) use ($user) {
                    $query->where('doctor_id', $user->id);
                })
                ->delete();

            ConfigBooking::insert($configBookingsData);

            $central_doctor = CentralDoctor::query()
                ->where('tenant_id', $cabinet->tenant_id)
                ->where('tenant_doctor_id', $user_id)
                ->first();

            if ($central_doctor && $user_id && $cabinet->tenant_id) {
                $booking_slots = getFreeSlots($central_doctor);
                // $booking_slots = fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $user);
                $central_doctor->booking_json = $booking_slots;
                $central_doctor->save();
            }

            $updatedConfigBookingsData = ConfigBooking::whereIn('booking_id',
                array_column($configBookingsData, 'booking_id'))
                ->where('appointment_type_id', $data['appointment_type_id'])
                ->get();

            if ($updatedConfigBookingsData->isNotEmpty()) {
                return ResponseBuilder::success($updatedConfigBookingsData);
            }

            if ($updatedConfigBookingsData->isEmpty()) {
                return ResponseBuilder::success();
            }
            return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_booking_config.')->build();

        });

        return $tenantResponse;
    }


}
