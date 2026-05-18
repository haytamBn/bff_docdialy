<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\SendHelpDeskMailJob;
use App\Models\Central\SupportRequest;
use App\Models\Central\SupportRequestDocument;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SupportRequestController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:helpcenter-list|helpcenter-create|helpcenter-edit|helpcenter-delete', ['only' => ['index', 'store', 'export']]);
        $this->middleware('permission:helpcenter-create', ['only' => ['store']]);
        $this->middleware('permission:helpcenter-edit', ['only' => ['update', 'patch']]);
        $this->middleware('permission:helpcenter-delete', ['only' => ['destroy']]);
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/backoffice/support-requests",
     *   summary="get list of support requests",
     *   tags={"BACKOFFICE"},
     *      @OA\Parameter(
     *          name="keyword",
     *          in="query",
     *          required=false,
     *          description="search by keyword"
     *      ),
     *      @OA\Parameter(
     *            name="doctor_name",
     *            in="query",
     *            required=false,
     *            description="search by doctor first_name lstt_name"
     *        ),
     *     @OA\Parameter(
     *           name="status",
     *           in="query",
     *           required=false,
     *           description="filter by status"
     *       ),
     *      @OA\Parameter(
     *            name="category",
     *            in="query",
     *            required=false,
     *            description="filter by category"
     *        ),
     *       @OA\Parameter(
     *             name="priority",
     *             in="query",
     *             required=false,
     *             description="filter by priority"
     *         ),
     *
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
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $support_requests = SupportRequest::query();

        if ($request->has('keyword') && $request->filled('keyword')) {
            $keyword = $request->keyword;
            $support_requests = $support_requests->whereHas('cabinet', function ($query) use ($keyword) {
                $query->where('name', 'ILIKE', "%{$keyword}%");
            });
        }

        if ($request->has('doctor_name') && $request->filled('doctor_name')) {
            $support_requests = $support_requests->where(
                DB::raw("CONCAT(doctor_first_name,' ',doctor_last_name)"),
                'ILIKE',
                "%" . $request->doctor_name . "%"
            );
        }

        if ($request->has('priority') && $request->filled('priority')) {
            $support_requests = $support_requests->where('priority', $request->priority);
        }

        if ($request->has('category') && $request->filled('category')) {
            $support_requests = $support_requests->where('category', $request->category);
        }

        if ($request->has('status') && $request->filled('status')) {
            $support_requests = $support_requests->where('status', $request->status);
        }

        $listSupportRequests = $support_requests->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        foreach ($listSupportRequests as $key => $support_request) {
            $listSupportRequests[$key] = $support_request->toArray();
        }

        $data = array_merge($listSupportRequests->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function export(Request $request)
    {
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        App::setLocale('fr');

        $support_requests = SupportRequest::with(['cabinet', 'responses', 'documents', 'created_by']);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $keyword = $request->keyword;
            $support_requests = $support_requests->whereHas('cabinet', function ($query) use ($keyword) {
                $query->where('name', 'ILIKE', "%{$keyword}%");
            });
        }

        if ($request->has('doctor_name') && $request->filled('doctor_name')) {
            $support_requests = $support_requests->where(
                DB::raw("CONCAT(doctor_first_name,' ',doctor_last_name)"),
                'ILIKE',
                "%" . $request->doctor_name . "%"
            );
        }

        if ($request->has('priority') && $request->filled('priority')) {
            $support_requests = $support_requests->where('priority', $request->priority);
        }

        if ($request->has('category') && $request->filled('category')) {
            $support_requests = $support_requests->where('category', $request->category);
        }

        if ($request->has('status') && $request->filled('status')) {
            $support_requests = $support_requests->where('status', $request->status);
        }

        $list = [];
        foreach ($support_requests->orderBy($order_by, $order)->get() as $support_request) {
            $list[] = $support_request->toArray();
        }

        $data = $list;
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
        $sheet->setTitle(__('excel.help_center_sheet'));

        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);

        $excel_name = 'support-requests.xlsx';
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
        $sheet->setCellValue('A1', __('excel.support_export_ticket'));
        $sheet->setCellValue('B1', __('excel.cabinet'));
        $sheet->setCellValue('C1', __('excel.support_header_category'));
        $sheet->setCellValue('D1', __('excel.date'));
        $sheet->setCellValue('E1', __('excel.status'));
        $sheet->setCellValue('F1', __('excel.support_priority_header'));

        $sheet->getStyle('A1:F1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'F1')->applyFromArray($styleArray1);

        foreach (range('A', 'F') as $columnID) {
            $sheet->getColumnDimension($columnID)
                ->setAutoSize(true);
        }
    }

    public function body(Worksheet $sheet, int $i, $data)
    {
        $dateVal = null;
        if (!empty($data['created_at'])) {
            $dateVal = Carbon::createFromTimestamp($data['created_at'])->format('d/m/Y H:i');
        }

        $category = $this->translateSupportCategory($data['category'] ?? null);
        $status = $this->translateSupportStatus($data['status'] ?? null);
        $priority = $this->translateSupportPriority($data['priority'] ?? null);

        $sheet->setCellValueExplicit('A' . $i, (string) ($data['id'] ?? ''), DataType::TYPE_STRING);
        $sheet->setCellValue('B' . $i, '' . ($data['cabinet_name'] ?? ''));
        $sheet->setCellValue('C' . $i, '' . ($category ?? ''));
        $sheet->setCellValue('D' . $i, $dateVal);
        $sheet->setCellValue('E' . $i, '' . ($status ?? ''));
        $sheet->setCellValue('F' . $i, '' . ($priority ?? ''));

        $sheet->getStyle('A' . $i . ':' . 'F' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }

    private function translateSupportStatus(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $key = 'excel.support_status_' . $value;
        $trans = __($key);

        return $trans !== $key ? $trans : $value;
    }

    private function translateSupportPriority(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $key = 'excel.support_priority_' . $value;
        $trans = __($key);

        return $trans !== $key ? $trans : $value;
    }

    private function translateSupportCategory(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $key = 'excel.support_category_' . $value;
        $trans = __($key);

        return $trans !== $key ? $trans : $value;
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/support-requests/stats",
     *   tags={"BACKOFFICE"},
     *   summary="Get support-requests stats (by status)",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getStats(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $support_requests = SupportRequest::query();

        if ($request->has('keyword') && $request->filled('keyword')) {
            $keyword = $request->keyword;
            $support_requests = $support_requests->whereHas('cabinet', function ($query) use ($keyword) {
                $query->where('name', 'ILIKE', "%{$keyword}%");
            });
        }

        if ($request->has('doctor_name') && $request->filled('doctor_name')) {
            $support_requests = $support_requests->where(
                DB::raw("CONCAT(doctor_first_name,' ',doctor_last_name)"),
                'ILIKE',
                "%" . $request->doctor_name . "%"
            );
        }

        if ($request->has('priority') && $request->filled('priority')) {
            $support_requests = $support_requests->where('priority', $request->priority);
        }

        if ($request->has('category') && $request->filled('category')) {
            $support_requests = $support_requests->where('category', $request->category);
        }

        if ($request->has('status') && $request->filled('status')) {
            $support_requests = $support_requests->where('status', $request->status);
        }
        $status_count = $support_requests
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $data = [
            'open_count' => $status_count->get('open', 0),
            'inprogress_count' => $status_count->get('in_progress', 0),
            'closed_count' => $status_count->get('closed', 0),
        ];

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/support-requests/{id}",
     *   summary="show support request",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="support-requests id"
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function show($id): \Symfony\Component\HttpFoundation\Response
    {
        $support_request = SupportRequest::find($id);
        if (!$support_request) {
            return ResponseBuilder::asError(404)->withMessage('support_request_not_found')->build();
        }

        return ResponseBuilder::success($support_request->toArray());
    }

    /**
     * @OA\Patch(
     *   path="/api/backoffice/support-requests/{id}",
     *   summary="Update support request",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="support rquest id"
     *     ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="support request object",
     *         @OA\JsonContent(ref="#/components/schemas/SupportRequestRequest")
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
    public function patch(Request $request, $id): \Symfony\Component\HttpFoundation\Response
    {
        $support_request = SupportRequest::find($id);
        if (!$support_request) {
            return ResponseBuilder::asError(404)->withMessage('support_request_not_found')->build();
        }

        $rules = [
            'status' => 'required|string|in:open,in_progress,closed',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $support_request->status = $request->status;
        $support_request->save();

        return ResponseBuilder::success($support_request->toArray());
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/support-requests",
     *   summary="Add support request",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="SupportRequest object",
     *         @OA\JsonContent(ref="#/components/schemas/SupportRequestRequest")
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
    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $rules = [
            'category' => 'required|string|in:technical_issues,usage_questions,account_issues,feedback_and_improvements,billing_and_subscription,general_support',
            'priority' => 'required|in:low,medium,high',
            'object' => 'required|string',
            'description' => 'nullable|string',
            'tenant_id' => 'required|string',
            'doctor_id' => 'required|string',
            'doctor_email' => 'required|email',
            'doctor_first_name' => 'required|string',
            'doctor_last_name' => 'required|string',
            'documents' => 'nullable|array|max:3',
            'documents.*.file' => 'nullable|mimes:png,jpeg,jpg,dcm,DCM',
            'documents.*.name' => 'required_with:documents.*.file|string',
            'documents.*.size' => 'required_with:documents.*.file|numeric|max:10485760',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $connected_user_id = auth('central-api')->id();

        $support_request = new SupportRequest();
        $support_request->category = $request->category;
        $support_request->priority = $request->priority;
        $support_request->tenant_id = $request->tenant_id;
        $support_request->tenant_doctor_id = $request->doctor_id;
        $support_request->doctor_first_name = $request->doctor_first_name;
        $support_request->doctor_last_name = $request->doctor_last_name;
        $support_request->object = $request->object;
        $support_request->description = $request->description ?? null;
        $support_request->created_by_id = $connected_user_id ?? null;
        $support_request->save();

        $doctor_name = ($request->doctor_first_name ?? null) . ' ' . ($request->doctor_last_name ?? null);
        $ticket_number = $support_request->id;
        $mail = $request->doctor_email;

        $details = [
            'ticket_number' => $ticket_number,
            'doctor_name' => $doctor_name,
            'to' => $mail
        ];
        if ($mail) {
            SendHelpDeskMailJob::dispatch($details, 'email_ticket_request');
        }

        if ($request->has('documents')) {
            $documents = $request->input('documents');
            $environment = app()->environment();

            foreach ($documents as $key => $file) {
                $file = $request->file("documents.$key.file");
                if ($file && $file->isValid()) {
                    $file_hash = hash_file('sha256', $file->getRealPath());
                    $uniqueId = Str::uuid();
                    $path = "$support_request->tenant_id/$support_request->tenant_doctor_id/support_requests/$support_request->id/$environment-$uniqueId";
                    $file_name = $request->input("documents.$key.name");
                    $upload_result = \Storage::putFileAs($path, $file, $file_name);
                    $public_url = Storage::url($upload_result);
                    $document = new SupportRequestDocument([
                        'support_request_id' => $support_request->id,
                        'name' => $request->input("documents.$key.name"),
                        'path' => $path,
                        'comment' => $request->input("documents.$key.comment"),
                        'size' => $request->input("documents.$key.size"),
                        'public_url' => $public_url,
                        'hash' => $file_hash,
                    ]);
                    $support_request->documents()->save($document);
                }
            }
        }

        return ResponseBuilder::success($support_request->toArray());
    }
}
