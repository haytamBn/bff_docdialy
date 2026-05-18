<?php

namespace App\Api\Central\V2\Controllers;

use App\Appointment;
use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\CmiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TransactionController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:invoices-list|invoices-create|invoices-edit|invoices-delete', ['only' => ['index', 'store', 'history', 'export']]);
        $this->middleware('permission:invoices-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:invoices-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:invoices-delete', ['only' => ['destroy']]);
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/backoffice/transactions/history",
     *   summary="get history of transactions",
     *   tags={"BACKOFFICE"},
     *      @OA\Parameter(
     *          name="cabinet_id",
     *          in="query",
     *          required=false,
     *          description="cabinet id"
     *      ),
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
    public function history(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $is_booked_from_website = $request->query('is_booked_from_website', null);

        $tenants = \Tenancy::all();
        $transactions = CmiResponse::orderBy($order_by, $order)->where('status', 'paid')
            ->whereNotNull('appointment_id');
        $transactions_cloned = clone $transactions;
        $transaction_ids = $transactions_cloned
            ->select('cabinet_id', 'appointment_id')
            ->get()
            ->groupBy('cabinet_id')
            ->map(function ($group) {
                return $group->pluck('appointment_id')->toArray();
            })
            ->toArray();

        $transformed_array = $this->fetchAppointmentsByTenant($tenants, $is_booked_from_website, $transaction_ids);

        $transactions = $this->getFilteredTransactions($transactions, $request, $order_by, $order, $page, $offset, $transformed_array);

        return $this->buildResponse($transactions, $transformed_array, $order_by, $order);
    }

    public function export(Request $request)
    {
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $is_booked_from_website = $request->query('is_booked_from_website', null);
        App::setLocale('fr');

        $tenants = \Tenancy::all();
        $transactions = CmiResponse::with('cabinet')->orderBy($order_by, $order)->where('status', 'paid')
            ->whereNotNull('appointment_id');
        $transactions_cloned = clone $transactions;
        $transaction_ids = $transactions_cloned
            ->select('cabinet_id', 'appointment_id')
            ->get()
            ->groupBy('cabinet_id')
            ->map(function ($group) {
                return $group->pluck('appointment_id')->toArray();
            })
            ->toArray();

        $transformed_array = $this->fetchAppointmentsByTenant($tenants, $is_booked_from_website, $transaction_ids);

        if ($request->filled('cabinet')) {
            $transactions->whereHas('cabinet', function ($query) use ($request) {
                $query->where('name', 'ILIKE', "%" . $request->cabinet . "%");
            });
        }

$filtered = $transactions->where(function ($query) use ($transformed_array) {
            foreach ($transformed_array as $tenant_id => $appointments) {
                if (!empty($appointments)) {
                    $appointment_ids = array_column($appointments, 'id');
                    $query->orWhere(function ($q) use ($tenant_id, $appointment_ids) {
                        $q->where('cabinet_id', $tenant_id)
                            ->whereIn('appointment_id', $appointment_ids);
                    });
                }
            }
        });
        $transaction_array = $filtered->get()->all();
        $enhanced_transactions = $this->enhanceTransactions($transaction_array, $transformed_array);

        $data = $enhanced_transactions;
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
        $sheet->setTitle(__('excel.payments_sheet'));

        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);

        $excel_name = 'paiements-en-ligne.xlsx';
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
        $sheet->setCellValue('A1', __('excel.online_payment_transaction'));
        $sheet->setCellValue('B1', __('excel.cabinet'));
        $sheet->setCellValue('C1', __('excel.patient'));
        $sheet->setCellValue('D1', __('excel.date'));
        $sheet->setCellValue('E1', __('excel.online_payment_source'));
        $sheet->setCellValue('F1', __('excel.amount'));
        $sheet->setCellValue('G1', __('excel.commission'));

        $sheet->getStyle('A1:G1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'G1')->applyFromArray($styleArray1);

        foreach (range('A', 'G') as $columnID) {
            $sheet->getColumnDimension($columnID)
                ->setAutoSize(true);
        }
    }

    public function body(Worksheet $sheet, int $i, $data)
    {
        $dateVal = null;
        if (!empty($data['date'])) {
            $dateVal = Carbon::createFromTimestamp($data['date'])->format('d/m/Y H:i');
        }

        $source = '';
        if (array_key_exists('is_booked_from_website', $data) && $data['is_booked_from_website'] !== null) {
            $source = $data['is_booked_from_website'] ? __('excel.online_source_site_web') : __('excel.online_source_erp');
        }

        $sheet->setCellValueExplicit('A' . $i, (string) ($data['transaction_id'] ?? ''), DataType::TYPE_STRING);
        $sheet->setCellValue('B' . $i, '' . ($data['cabinet_name'] ?? ''));
        $sheet->setCellValue('C' . $i, '' . ($data['patient_name'] ?? ''));
        $sheet->setCellValue('D' . $i, $dateVal);
        $sheet->setCellValue('E' . $i, $source);
        $sheet->setCellValue('F' . $i, '' . ($data['price'] ?? ''));
        $sheet->setCellValue('G' . $i, '' . ($data['commission'] ?? ''));

        $sheet->getStyle('A' . $i . ':' . 'G' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }

    

    private function fetchAppointmentsByTenant($tenants, $is_booked_from_website, $transaction_ids): array
    {
        $result = [];
        foreach ($tenants as $tenant) {
            $result[] = $tenant->run(function () use ($tenant, $is_booked_from_website, $transaction_ids) {
                $cabinet_id = $this->getCabinetId($tenant->id);
                if ($cabinet_id && isset($transaction_ids[$cabinet_id])) {
                    $appointment_ids = array_filter($transaction_ids[$cabinet_id]);

                    $appointments = $this->getAppointments($is_booked_from_website, $appointment_ids);

                    if ($appointments->isNotEmpty()) {
                        return [
                            'tenant' => $cabinet_id,
                            'appointments' => $this->transformAppointments($appointments),
                        ];
                    }
                }
            });
        }

        return $this->transformTenantResults($result);
    }

    private function getCabinetId($tenant_id)
    {
        return Cabinet::where('tenant_id', $tenant_id)->first()->id ?? null;
    }

    private function getAppointments($is_booked_from_website, $appointment_ids)
    {
        $query = Appointment::with('patient')->whereIn('id', $appointment_ids);

        if ($is_booked_from_website) {
            $query->where('is_booked_from_website', $is_booked_from_website);
        }

        return $query->get(['id', 'is_booked_from_website', 'patient_id']);
    }

    private function transformAppointments($appointments)
    {
        return $appointments->map(function ($appointment) {
            return [
                'id' => $appointment->id,
                'is_booked_from_website' => $appointment->is_booked_from_website ?? null,
                'patient_name' => optional($appointment->patient)->first_name . ' ' . optional($appointment->patient)->last_name ?? null,
                'patient_phone' => optional($appointment->patient)->mobile ?? null,
            ];
        })->toArray();
    }

    private function transformTenantResults(array $result): array
    {
        $transformed_array = [];

        foreach ($result as $item) {
            if ($item) {
                $transformed_array[$item['tenant']] = $item['appointments'];
            }
        }

        return $transformed_array;
    }

    private function getFilteredTransactions($transactions, Request $request, $order_by, $order, $page, $offset, array $transformed_array)
    {
        if ($request->filled('cabinet')) {
            $transactions->whereHas('cabinet', function ($query) use ($request) {
                $query->where('name', 'ILIKE', "%" . $request->cabinet . "%");
            });
        }

        $transactions = $transactions->where(function ($query) use ($transformed_array) {
            foreach ($transformed_array as $tenant_id => $appointments) {
                if (!empty($appointments)) {
                    $appointment_ids = array_column($appointments, 'id');
                    $query->orWhere(function ($q) use ($tenant_id, $appointment_ids) {
                        $q->where('cabinet_id', $tenant_id)
                            ->whereIn('appointment_id', $appointment_ids);
                    });
                }
            }
        });

        return $transactions->paginate($offset, ['*'], 'page', $page);
    }

    private function buildResponse($transactions, $transformed_array, $order_by, $order): \Symfony\Component\HttpFoundation\Response
    {
        $transaction_array = $transactions->items();

        $enhanced_transactions = $this->enhanceTransactions($transaction_array, $transformed_array);

        $data = $transactions->toArray();
        $data['data'] = $enhanced_transactions;

        $data = array_merge($data, ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    private function enhanceTransactions(array $transactions, array $transformed_array): array
    {
        return collect($transactions)->map(function ($transaction) use ($transformed_array) {
            foreach ($transformed_array as $tenant_id => $appointments) {
                foreach ($appointments as $appointment) {
                    if ($appointment['id'] === $transaction->appointment_id && $transaction->cabinet_id === $tenant_id) {
                        return array_merge($transaction->toArray(), [
                            'is_booked_from_website' => $appointment['is_booked_from_website'],
                            'patient_name' => $appointment['patient_name'],
                            'patient_phone' => $appointment['patient_phone'],
                        ]);
                    }
                }
            }

            return $transaction->toArray();
        })->toArray();
    }
}
