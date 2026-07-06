<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\Coupon;
use App\Models\Central\Invoice;
use App\Models\Central\Offer;
use App\Models\Central\Pack;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Services\InvoiceDocument\Create as CreateDocument;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Central\Payment;
use App\Models\Central\InvoiceHistory;
use App\Models\Central\CabinetClassification;
use App\Services\CabinetBehavior\CabinetBehaviorFeatureService;

class InvoiceController extends Controller
{

    /**
     * Create a new InvoiceController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:invoices-list', ['only' => [
            'index',
            'globalIndex',
            'dashboard',
            'exportUnpaid',
            'invoiceById',
            'listOffers',
            'listPacks',
            'listCoupons'
        ]]);
        $this->middleware('permission:invoices-create', ['only' => ['store']]);
        $this->middleware('permission:invoices-edit', ['only' => ['update']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/invoices",
     *   tags={"BACKOFFICE"},
     *   summary="Get all invoices",
     *   @OA\Parameter(name="id",in="path",required=true,description="Cabinet id"),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param string $id
     */
    public function index(Request $request, $id)
    {

        $offset = $request->query('offset', 1);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $invoices = Invoice::with([
            'cabinet.city.country',
            'invoiceLines',
            'payments.attachments',
            'histories.user'
        ])
            ->withCount('documents')
            ->whereHas('cabinet')
            ->where('cabinet_id', $id);
        if ($request->has('keyword') && $request->filled('keyword')) {
            $invoices = $invoices->where(
                DB::raw("CONCAT(reference, ' ', status)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('coupon_id') && $request->filled("coupon_id")) {
            $invoices = $invoices->where(
                "coupon_id",
                $request->coupon_id
            );
        }

        if ($request->has('payment_type') && $request->filled("payment_type")) {
            $invoices = $invoices->where(
                "payment_type",
                $request->payment_type
            );
        }

        if ($request->has('offer_id') && $request->filled('offer_id')) {
            $invoices = $invoices->whereHas('invoiceLines', function ($query) use ($request) {
                $query->where('product_id', $request->offer_id)->where('category', 'offer');
            });
        }

        if ($request->has('pack_id') && $request->filled('pack_id')) {
            $invoices = $invoices->whereHas('invoiceLines', function ($query) use ($request) {
                $query->where('product_id', $request->pack_id)->where('category', 'pack');
            });
        }
        $totalData = [
            "total_packs" => 0,
            "total_offers" => 0,
            "total" => 0
        ];

        $totalInvoices = clone $invoices;
        $listInvoices = [];
        foreach ($totalInvoices->orderBy($order_by, $order)->get() as $invoice) {
            $dataInvoice = $this->toArray($invoice);
            if ($dataInvoice["offers"]) {
                foreach ($dataInvoice["offers"] as $offer) {
                    $totalData["total_offers"] += intval($offer["price"]);
                }
            }

            if ($dataInvoice["packs"]) {
                foreach ($dataInvoice["packs"] as $pack) {
                    $totalData["total_packs"] += intval($pack["price"]);
                }
            }
            $listInvoices[] = $dataInvoice;
        }

        $invoices = $invoices->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        $invoices->setCollection($invoices->getCollection()->map(function ($invoice) {
            return $this->toArray($invoice);
        }));

        $totalData["total"] = $totalData["total_packs"] + $totalData["total_offers"];
        $data = array_merge($invoices->toArray(), ['order_by' => $order_by, 'order' => $order, "total_general" => $totalData]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function globalIndex(Request $request)
    {
        $this->syncOverdueInvoiceStatuses();

        $offset = $request->query('offset', 1);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $invoices = Invoice::with([
            'cabinet.city.country',
            'invoiceLines',
            'payments.attachments',
            'histories.user'
        ])
            ->withCount('documents')
            ->whereHas('cabinet');
        $this->applyGlobalInvoiceFilters($invoices, $request);

        $paginated = $invoices->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        $paginated->setCollection($paginated->getCollection()->map(function ($invoice) {
            return $this->toArray($invoice);
        }));
        $data = array_merge($paginated->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function exportUnpaid(Request $request)
    {
        $this->syncOverdueInvoiceStatuses();

        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $invoices = Invoice::with(['cabinet', 'payments']);
        $this->applyGlobalInvoiceFilters($invoices, $request);
        $this->applyUnpaidInvoicesFilter($invoices);

        $data = [];
        foreach ($invoices->orderBy($order_by, $order)->get() as $invoice) {
            $data[] = $this->toArray($invoice);
        }

        if (count($data) === 0) {
            return ResponseBuilder::success(['url' => []]);
        }

        return ResponseBuilder::success(['url' => $this->unpaidInvoicesExcelGenerator($data)]);
    }

    private function applyGlobalInvoiceFilters($invoices, Request $request)
    {
        $year = $this->resolveInvoiceYear($request);
        $invoices->whereYear('created_at', $year);

        if ($request->has('status') && $request->filled('status')) {
            $invoices->where('status', $request->status);
        }

        $paymentType = $request->query('payment_type', $request->query('payment_method'));
        if (!empty($paymentType)) {
            $invoices->where(function ($q) use ($paymentType) {
                $q->where('payment_type', $paymentType)
                    ->orWhereHas('payments', function ($paymentQuery) use ($paymentType) {
                        $paymentQuery->where('payment_method', $paymentType);
                    });
            });
        }

        if ($request->has('cabinet_id') && $request->filled('cabinet_id')) {
            $invoices->where('cabinet_id', $request->cabinet_id);
        }

        if ($request->has('start_date') && $request->filled('start_date')) {
            $invoices->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->filled('end_date')) {
            $invoices->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->has('due_start_date') && $request->filled('due_start_date')) {
            $invoices->whereDate('due_date', '>=', $request->due_start_date);
        }

        if ($request->has('due_end_date') && $request->filled('due_end_date')) {
            $invoices->whereDate('due_date', '<=', $request->due_end_date);
        }

        if ($request->boolean('overdue_only')) {
            $today = Carbon::today()->toDateString();

            $this->applyUnpaidInvoicesFilter($invoices);
            $invoices->where(function ($q) use ($today) {
                $q->where('status', 'overdue')
                    ->orWhereDate('due_date', '<', $today);
            });
        }

        if ($request->has('keyword') && $request->filled('keyword')) {
            $keyword = "%" . $request->keyword . "%";
            $invoices->where(function ($q) use ($keyword) {
                $q->where('reference', 'ILIKE', $keyword)
                    ->orWhereHas('cabinet', function ($q2) use ($keyword) {
                        $q2->where('name', 'ILIKE', $keyword);
                    });
            });
        }

        if ($request->has('type') && $request->filled('type')) {
            $this->applyInvoiceTypeFilter($invoices, $request->type);
        }
    }

    private function resolveInvoiceYear(Request $request): int
    {
        $year = (int) $request->query('year', Carbon::now()->year);

        if ($year < 2000 || $year > Carbon::now()->addYear()->year) {
            return Carbon::now()->year;
        }

        return $year;
    }

    private function applyInvoiceTypeFilter($invoices, $type)
    {
        if (in_array($type, ['offer', 'subscription', 'abonnement'])) {
            $invoices->whereHas('invoiceLines', function ($q) {
                $q->where('category', 'offer');
            });
            return;
        }

        if (in_array($type, ['pack', 'pack_sms', 'sms', 'stockage', 'storage'])) {
            $invoices->whereHas('invoiceLines', function ($q) use ($type) {
                $q->where('category', 'pack');

                if (in_array($type, ['pack_sms', 'sms', 'stockage', 'storage'])) {
                    $packIds = Pack::where(function ($packQuery) use ($type) {
                        if (in_array($type, ['pack_sms', 'sms'])) {
                            $packQuery->whereRaw('LOWER(name) LIKE ?', ['%sms%'])
                                ->orWhereRaw('LOWER(unit) LIKE ?', ['%sms%']);
                        } else {
                            $packQuery->whereRaw('LOWER(name) LIKE ?', ['%stockage%'])
                                ->orWhereRaw('LOWER(name) LIKE ?', ['%storage%'])
                                ->orWhereRaw('LOWER(unit) LIKE ?', ['%stockage%'])
                                ->orWhereRaw('LOWER(unit) LIKE ?', ['%storage%']);
                        }
                    })->pluck('id');

                    $q->whereIn('product_id', $packIds);
                }
            });
        }
    }

    private function applyUnpaidInvoicesFilter($invoices)
    {
        $invoices->whereRaw(
            "total > COALESCE((SELECT SUM(amount) FROM payments WHERE payments.invoice_id = invoices.id AND payments.deleted_at IS NULL), 0)"
        );
    }

    private function syncOverdueInvoiceStatuses(): int
    {
        $today = Carbon::today()->toDateString();

        return Invoice::whereNotIn('status', ['paid', 'canceled', 'overdue'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->whereRaw(
                "total > COALESCE((SELECT SUM(amount) FROM payments WHERE payments.invoice_id = invoices.id AND payments.deleted_at IS NULL), 0)"
            )
            ->update(['status' => 'overdue']);
    }

    private function unpaidInvoicesExcelGenerator(array $data)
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

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Factures impayees');

        $this->unpaidInvoicesHeader($sheet, $styleArray1);

        $rowNumber = 2;
        foreach ($data as $invoice) {
            $this->unpaidInvoicesBody($sheet, $rowNumber, $invoice);
            $rowNumber++;
        }

        $writer = new Xlsx($spreadsheet);

        $excelName = 'factures-impayees-' . Carbon::now()->format('YmdHis') . '.xlsx';
        $filePath = "exports/{$excelName}";
        $tempDirectory = storage_path("app/temp");
        $tempFilePath = "{$tempDirectory}/{$excelName}";

        if (!file_exists($tempDirectory)) {
            mkdir($tempDirectory, 0755, true);
        }

        $writer->save($tempFilePath);

        try {
            Storage::disk('scaleway')->put($filePath, file_get_contents($tempFilePath));
            unlink($tempFilePath);

            return Storage::temporaryUrl($filePath, now()->addSeconds(3600));
        } catch (\Throwable $exception) {
            $publicDirectory = public_path('exports');
            $publicFilePath = "{$publicDirectory}/{$excelName}";

            if (!file_exists($publicDirectory)) {
                mkdir($publicDirectory, 0755, true);
            }

            rename($tempFilePath, $publicFilePath);

            return url("exports/{$excelName}");
        }
    }

    private function unpaidInvoicesHeader(Worksheet $sheet, array $styleArray1)
    {
        $headers = [
            'A1' => 'ID facture',
            'B1' => 'Cabinet',
            'C1' => 'Date facture',
            'D1' => 'Echeance',
            'E1' => 'Type',
            'F1' => 'HT',
            'G1' => 'TVA',
            'H1' => 'TTC',
            'I1' => 'Montant paye',
            'J1' => 'Reste a payer',
            'K1' => 'Mode',
            'L1' => 'Statut',
        ];

        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $sheet->getStyle('A1:L1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1:L1')->applyFromArray($styleArray1);

        foreach (range('A', 'L') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
    }

    private function unpaidInvoicesBody(Worksheet $sheet, int $rowNumber, array $invoice)
    {
        $sheet->setCellValueExplicit("A{$rowNumber}", $invoice['reference'], DataType::TYPE_STRING);
        $sheet->setCellValue("B{$rowNumber}", $invoice['cabinet']['name'] ?? '');
        $sheet->setCellValue("C{$rowNumber}", !empty($invoice['date']) ? Carbon::createFromTimestamp($invoice['date'])->format('d/m/Y') : '');
        $sheet->setCellValue("D{$rowNumber}", !empty($invoice['due_date']) ? Carbon::parse($invoice['due_date'])->format('d/m/Y') : '');
        $sheet->setCellValue("E{$rowNumber}", $this->invoiceExportType($invoice));
        $sheet->setCellValue("F{$rowNumber}", $invoice['subtotal'] ?? 0);
        $sheet->setCellValue("G{$rowNumber}", $invoice['total_tax'] ?? 0);
        $sheet->setCellValue("H{$rowNumber}", $invoice['total'] ?? 0);
        $sheet->setCellValue("I{$rowNumber}", $invoice['paid_amount'] ?? 0);
        $sheet->setCellValue("J{$rowNumber}", $invoice['remaining_amount'] ?? 0);
        $sheet->setCellValue("K{$rowNumber}", $invoice['payment_type'] ?? '');
        $sheet->setCellValue("L{$rowNumber}", $invoice['status'] ?? '');
    }

    private function invoiceExportType(array $invoice): string
    {
        if (!empty($invoice['offers'])) {
            return 'abonnement';
        }

        if (!empty($invoice['packs'])) {
            return 'pack';
        }

        return '';
    }

    public function dashboard(Request $request)
    {
        $this->syncOverdueInvoiceStatuses();

        $scope = $request->query('scope', 'overview');
        if (!in_array($scope, ['overview', 'behavior', 'reminders'])) {
            $scope = 'overview';
        }
        $classificationSource = $request->query('classification_source', 'svm');
        if (!in_array($classificationSource, ['svm', 'rule_based'])) {
            $classificationSource = 'svm';
        }

        $selectedYear = (int) $request->query('year', Carbon::now()->year);
        if ($selectedYear < 2000 || $selectedYear > Carbon::now()->addYear()->year) {
            $selectedYear = Carbon::now()->year;
        }

        if ($scope === 'reminders') {
            return ResponseBuilder::asSuccess()->withData([
                'selected_year' => $selectedYear,
                'recent_payment_reminders' => $this->dashboardRecentPaymentReminders($selectedYear),
                'available_years' => [$selectedYear]
            ])->build();
        }

        $chartPeriod = $request->query('chart_period', 'year');
        if (!in_array($chartPeriod, ['year', 'month', 'range'])) {
            $chartPeriod = 'year';
        }

        $chartYear = (int) $request->query('chart_year', Carbon::now()->year);
        if ($chartYear < 2000 || $chartYear > Carbon::now()->addYear()->year) {
            $chartYear = Carbon::now()->year;
        }
        $chartMonth = (int) $request->query('chart_month', Carbon::now()->month);
        if ($chartMonth < 1 || $chartMonth > 12) {
            $chartMonth = Carbon::now()->month;
        }

        $allInvoices = Invoice::with(['cabinet', 'payments'])->get();
        $invoices = $allInvoices->filter(function ($invoice) use ($selectedYear) {
            return $invoice->created_at && Carbon::parse($invoice->created_at)->year === $selectedYear;
        })->values();

        if ($scope === 'behavior') {
            return ResponseBuilder::asSuccess()->withData([
                'selected_year' => $selectedYear,
                'classification_source' => $classificationSource,
                'cabinet_behavior' => $this->dashboardCabinetBehavior($invoices, $classificationSource),
                'available_years' => [$selectedYear]
            ])->build();
        }

        $totalFacture = $invoices->sum('total');
        $totalEncaisse = $invoices->sum(function ($invoice) {
            return $invoice->payments->sum('amount');
        });
        $montantEnAttente = 0;
        $montantEnRetard = 0;

        foreach ($invoices as $invoice) {
            $paid = $invoice->payments->sum('amount');
            $remaining = $invoice->total - $paid;
            if ($remaining > 0) {
                if ($invoice->status === 'overdue' || ($invoice->due_date && Carbon::parse($invoice->due_date)->startOfDay()->isPast())) {
                    $montantEnRetard += $remaining;
                } else {
                    $montantEnAttente += $remaining;
                }
            }
        }

        $availableYears = collect()
            ->merge($allInvoices->pluck('created_at')->filter()->map(function ($date) {
                return Carbon::parse($date)->year;
            }))
            ->merge(Payment::pluck('payment_date')->filter()->map(function ($date) {
                return Carbon::parse($date)->year;
            }))
            ->unique()
            ->sortByDesc(function ($year) {
                return $year;
            })
            ->values()
            ->toArray();

        if (count($availableYears) === 0) {
            $availableYears = [Carbon::now()->year];
        }

        $shouldBuildChart = $request->has('chart_period') ||
            $request->has('chart_year') ||
            $request->has('chart_month') ||
            $request->has('chart_start_date') ||
            $request->has('chart_end_date');

        if ($chartPeriod === 'month') {
            $chartStartDate = Carbon::create($chartYear, $chartMonth, 1)->startOfDay();
            $chartEndDate = $chartStartDate->copy()->endOfMonth();
            $chartStep = 'day';
        } elseif ($chartPeriod === 'range') {
            try {
                $chartStartDate = $request->filled('chart_start_date')
                    ? Carbon::parse($request->query('chart_start_date'))->startOfDay()
                    : Carbon::now()->startOfMonth();
                $chartEndDate = $request->filled('chart_end_date')
                    ? Carbon::parse($request->query('chart_end_date'))->endOfDay()
                    : Carbon::now()->endOfDay();
            } catch (\Throwable $exception) {
                $chartStartDate = Carbon::now()->startOfMonth();
                $chartEndDate = Carbon::now()->endOfDay();
            }

            if ($chartEndDate->lt($chartStartDate)) {
                $chartEndDate = $chartStartDate->copy()->endOfDay();
            }

            $chartStep = 'day';
        } else {
            $chartStartDate = Carbon::create($chartYear, 1, 1)->startOfMonth();
            $chartEndDate = $chartStartDate->copy()->addMonths(11)->endOfMonth();
            $chartStep = 'month';
        }

        $chart = [];

        if ($shouldBuildChart) {
            $payments = Payment::whereDate('payment_date', '>=', $chartStartDate->toDateString())
                ->whereDate('payment_date', '<=', $chartEndDate->toDateString())
                ->get();
            $bucketStart = $chartStartDate->copy();

            while ($bucketStart->lte($chartEndDate)) {
                $bucketEnd = $chartStep === 'month'
                    ? $bucketStart->copy()->endOfMonth()
                    : $bucketStart->copy()->endOfDay();
                if ($bucketEnd->gt($chartEndDate)) {
                    $bucketEnd = $chartEndDate->copy();
                }

                $bucketInvoices = $allInvoices->filter(function ($invoice) use ($bucketStart, $bucketEnd) {
                    return $invoice->created_at && Carbon::parse($invoice->created_at)->betweenIncluded($bucketStart, $bucketEnd);
                });

                $bucketWaiting = 0;
                $bucketOverdue = 0;

                foreach ($bucketInvoices as $invoice) {
                    $paid = $invoice->payments->sum('amount');
                    $remaining = $invoice->total - $paid;

                    if ($remaining > 0) {
                        if ($invoice->status === 'overdue' || ($invoice->due_date && Carbon::parse($invoice->due_date)->startOfDay()->isPast())) {
                            $bucketOverdue += $remaining;
                        } else {
                            $bucketWaiting += $remaining;
                        }
                    }
                }

                $bucketPayments = $payments->filter(function ($payment) use ($bucketStart, $bucketEnd) {
                    return $payment->payment_date && Carbon::parse($payment->payment_date)->betweenIncluded($bucketStart, $bucketEnd);
                });

                $chart[] = [
                    'month' => $chartStep === 'month'
                        ? $bucketStart->format('M')
                        : $bucketStart->format('d/m'),
                    'total_facture' => round($bucketInvoices->sum('total'), 2),
                    'total_encaisse' => round($bucketPayments->sum('amount'), 2),
                    'montant_en_attente' => round($bucketWaiting, 2),
                    'montant_en_retard' => round($bucketOverdue, 2),
                ];

                $bucketStart = $chartStep === 'month'
                    ? $bucketStart->copy()->addMonth()->startOfMonth()
                    : $bucketStart->copy()->addDay()->startOfDay();
            }
        }
        $overdueInvoices = $this->dashboardOverdueInvoices($invoices);
        $cabinetBehavior = $this->dashboardCabinetBehavior($invoices, $classificationSource);
        $recentPaymentReminders = $this->dashboardRecentPaymentReminders($selectedYear);

        return ResponseBuilder::asSuccess()->withData([
            'selected_year' => $selectedYear,
            'total_facture' => $totalFacture,
            'total_encaisse' => $totalEncaisse,
            'montant_en_attente' => $montantEnAttente,
            'montant_en_retard' => $montantEnRetard,
            'invoice_count' => $invoices->count(),
            'overdue_invoices_count' => $overdueInvoices['count'],
            'overdue_invoices' => $overdueInvoices['items'],
            'recent_payment_reminders' => $recentPaymentReminders,
            'cabinet_behavior' => $cabinetBehavior,
            'chart' => $chart,
            'chart_period' => $chartPeriod,
            'chart_year' => $chartYear,
            'chart_month' => $chartMonth,
            'chart_start_date' => $chartStartDate->toDateString(),
            'chart_end_date' => $chartEndDate->toDateString(),
            'available_years' => $availableYears
        ])->build();
    }

    private function dashboardRecentPaymentReminders($year = null)
    {
        $query = InvoiceHistory::with('invoice.cabinet')
            ->whereIn('action', [
                'payment_reminder_before_due',
                'payment_reminder_overdue',
                'payment_reminder_overdue_repeat',
            ]);

        if ($year) {
            $query->whereYear('created_at', $year);
        }

        return $query
            ->orderBy('created_at', 'desc')
            ->take(30)
            ->get()
            ->map(function ($history) {
                $invoice = $history->invoice;
                $dueDate = optional($invoice)->due_date
                    ? Carbon::parse($invoice->due_date)->startOfDay()
                    : null;
                $sentAt = Carbon::parse($history->created_at)->startOfDay();

                if ($history->action === 'payment_reminder_before_due') {
                    $days = $dueDate ? $sentAt->diffInDays($dueDate) : 5;
                    $label = "Rappel avant échéance ({$days}j restants)";
                } else {
                    $days = $dueDate ? $dueDate->diffInDays($sentAt) : 0;
                    $label = "Relance retard ({$days}j)";
                }

                return [
                    'id' => $history->id,
                    'action' => $history->action,
                    'label' => $label,
                    'days' => $days,
                    'invoice_reference' => optional($invoice)->reference,
                    'cabinet' => optional(optional($invoice)->cabinet)->name,
                    'sent_at' => Carbon::parse($history->created_at)->format('Y-m-d H:i'),
                ];
            })
            ->toArray();
    }

    private function dashboardOverdueInvoices($invoices)
    {
        $today = Carbon::today();
        $items = $invoices->filter(function ($invoice) use ($today) {
            $remaining = $invoice->total - $invoice->payments->sum('amount');
            return $remaining > 0 &&
                ($invoice->status === 'overdue' ||
                    ($invoice->due_date && Carbon::parse($invoice->due_date)->startOfDay()->lt($today)));
        })->sortBy(function ($invoice) {
            return $invoice->due_date ?: Carbon::now()->toDateString();
        });

        return [
            'count' => $items->count(),
            'items' => $items->take(5)->map(function ($invoice) use ($today) {
                $dueDate = $invoice->due_date ? Carbon::parse($invoice->due_date)->startOfDay() : null;
                $remaining = $invoice->total - $invoice->payments->sum('amount');

                return [
                    'id' => $invoice->id,
                    'reference' => $invoice->reference,
                    'cabinet' => optional($invoice->cabinet)->name,
                    'due_date' => $invoice->due_date,
                    'days_overdue' => $dueDate ? $dueDate->diffInDays($today) : 0,
                    'remaining_amount' => round($remaining, 2),
                    'devise_code' => optional(optional($invoice->cabinet)->city)->country->code ?? 'DH',
                ];
            })->values()->toArray(),
        ];
    }

    private function dashboardCabinetBehavior($invoices, $requestedSource = 'svm')
    {
        $summary = [
            'client_fidele' => 0,
            'client_regulier' => 0,
            'client_a_surveiller' => 0,
            'risque_retard' => 0,
        ];
        $items = [];
        $today = Carbon::today();

        foreach ($invoices->groupBy('cabinet_id') as $cabinetId => $cabinetInvoices) {
            $cabinet = optional($cabinetInvoices->first())->cabinet;
            if (!$cabinet) {
                continue;
            }

            $totalInvoices = $cabinetInvoices->count();
            $totalInvoiced = $cabinetInvoices->sum('total');
            $unpaidAmount = 0;
            $overdueCount = 0;
            $paidInvoices = 0;
            $paidOnTime = 0;
            $delaySum = 0;
            $delayCount = 0;

            foreach ($cabinetInvoices as $invoice) {
                $paid = $invoice->payments->sum('amount');
                $remaining = max($invoice->total - $paid, 0);
                $unpaidAmount += $remaining;

                $dueDate = $invoice->due_date ? Carbon::parse($invoice->due_date)->startOfDay() : null;
                $isOverdue = $remaining > 0 && $dueDate && $dueDate->lt($today);
                if ($invoice->status === 'overdue' || $isOverdue) {
                    $overdueCount++;
                }

                if ($paid >= $invoice->total && $invoice->payments->count() > 0) {
                    $paidInvoices++;
                    $lastPaymentDate = $invoice->payments
                        ->pluck('payment_date')
                        ->filter()
                        ->map(function ($date) {
                            return Carbon::parse($date)->startOfDay();
                        })
                        ->sort()
                        ->last();

                    if ($dueDate && $lastPaymentDate) {
                        if ($lastPaymentDate->lte($dueDate)) {
                            $paidOnTime++;
                        }

                        $delaySum += max($dueDate->diffInDays($lastPaymentDate, false), 0);
                        $delayCount++;
                    }
                }
            }

            $reminderCount = InvoiceHistory::whereIn('invoice_id', $cabinetInvoices->pluck('id'))
                ->whereIn('action', [
                    'payment_reminder_before_due',
                    'payment_reminder_overdue',
                    'payment_reminder_overdue_repeat',
                ])
                ->count();
            $paidOnTimeRate = $paidInvoices > 0 ? round(($paidOnTime / $paidInvoices) * 100, 1) : 0;
            $averageDelay = $delayCount > 0 ? round($delaySum / $delayCount, 1) : 0;
            $ruleBasedClassification = app(CabinetBehaviorFeatureService::class)->classify(
                $totalInvoices,
                $paidOnTimeRate,
                $averageDelay,
                $overdueCount,
                $unpaidAmount,
                $totalInvoiced,
                $reminderCount
            );
            $classification = $ruleBasedClassification;
            $classificationSource = 'rule_based';
            $confidenceScore = null;
            $svmClassification = null;
            $svmConfidenceScore = null;

            $storedSvmClassification = CabinetClassification::where('cabinet_id', $cabinetId)
                ->where('classification_source', 'svm')
                ->latest('classified_at')
                ->first();

            if ($storedSvmClassification) {
                $svmClassification = $storedSvmClassification->predicted_class;
                $svmConfidenceScore = $storedSvmClassification->confidence_score;
            }

            if ($requestedSource === 'svm' && $storedSvmClassification) {
                $classification = $svmClassification;
                $classificationSource = 'svm';
                $confidenceScore = $svmConfidenceScore;
            }

            $summary[$classification]++;
            $items[] = [
                'cabinet_id' => $cabinetId,
                'cabinet_name' => $cabinet->name,
                'classification' => $classification,
                'classification_source' => $classificationSource,
                'confidence_score' => $confidenceScore,
                'rule_based_classification' => $ruleBasedClassification,
                'svm_classification' => $svmClassification,
                'svm_confidence_score' => $svmConfidenceScore,
                'total_invoices' => $totalInvoices,
                'paid_on_time_rate' => $paidOnTimeRate,
                'average_payment_delay' => $averageDelay,
                'overdue_invoice_count' => $overdueCount,
                'unpaid_amount' => round($unpaidAmount, 2),
                'reminder_count' => $reminderCount,
            ];
        }

        $priority = [
            'risque_retard' => 0,
            'client_a_surveiller' => 1,
            'client_regulier' => 2,
            'client_fidele' => 3,
        ];

        usort($items, function ($a, $b) use ($priority) {
            if ($priority[$a['classification']] === $priority[$b['classification']]) {
                return $b['unpaid_amount'] <=> $a['unpaid_amount'];
            }

            return $priority[$a['classification']] <=> $priority[$b['classification']];
        });

        return [
            'summary' => $summary,
            'items' => $items,
            'preview' => array_slice($items, 0, 6),
        ];
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Invoice $invoice)
    {
        $invoiceLines = $invoice->relationLoaded('invoiceLines')
            ? $invoice->invoiceLines
            : $invoice->invoiceLines()->get();
        $cabinet = $invoice->cabinet;
        $payments = $invoice->relationLoaded('payments')
            ? $invoice->payments
            : $invoice->payments()->with('attachments')->get();
        $paidAmount = $payments->sum('amount');
        $offers = [];
        $packs = [];
        foreach ($invoiceLines as $invoiceLine) {
            if ($invoiceLine->category === 'offer') {
                $offer = Offer::find($invoiceLine->product_id);
                if ($offer) {
                    $offers[] = [
                        'id' => $invoiceLine->id,
                        'cabinet_id' => $invoice->cabinet_id,
                        'price' => $invoiceLine->price,
                        'duration' => $invoiceLine->duration,
                        'offer' => [
                            'id' => $offer->id,
                            'name' => $offer->name,
                            'nbr_patients' => $offer->nbr_patients,
                            'nbr_minutes_teleconsultation' => $offer->nbr_minutes_teleconsultation,
                            'nbr_users' => $offer->nbr_users,
                            'storage_size' => $offer->storage_size,
                            'customized' => $offer->customized,
                            'active' => $offer->active
                        ]
                    ];
                }
            }
            if ($invoiceLine->category === 'pack') {
                $pack = Pack::find($invoiceLine->product_id);
                if ($pack) {
                    $packs[] = [
                        'id' => $invoiceLine->id,
                        'cabinet_id' => $invoice->cabinet_id,
                        'price' => $invoiceLine->price,
                        'duration' => $invoiceLine->duration,
                        'pack' => [
                            'id' => $pack->id,
                            'name' => $pack->name,
                            'unit' => $pack->unit,
                            'pack_limit' => $pack->pack_limit,
                            'price' => $pack->price,
                            'duration' => $pack->duration,
                            'active' => $pack->active,
                            'pack_object_id' => $pack->pack_object_id,
                            'pack_object' => optional($pack->packObject)->name
                        ]
                    ];
                }
            }
        }
        $couponData = [
            "coupon_code" => ""
        ];
        if ($invoice->coupon_id) {
            $coupon = Coupon::find($invoice->coupon_id);
            $couponData = [
                "coupon_code" => optional($coupon)->code
            ];
        }
        $createdAt = new \DateTime($invoice->created_at);
        return array_merge([
            'id' => $invoice->id,
            'cabinet_id' => $invoice->cabinet_id,
            'cabinet' => [
                'id' => $cabinet->id,
                'email' => $cabinet->email,
                'name' => $cabinet->name,
                'mobile' => $cabinet->mobile,
                'address' => $cabinet->address,
                'website' => $cabinet->website,
                'fax' => $cabinet->fax,
                'landline' => $cabinet->landline,
                'city_id' => $cabinet->city_id
            ],
            'packs' => $packs,
            'offers' => $offers,
            'coupon_id' => $invoice->coupon_id,
            'discount' => $invoice->discount,
            'subtotal' => $invoice->subtotal,
            'total_tax' => $invoice->total_tax,
            'total' => $invoice->total,
            'type' => $this->invoiceTypeLabel($invoice),
            'types' => $this->invoiceTypeLabels($invoice),
            'status' => $invoice->status,
            'due_date' => $invoice->due_date,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $invoice->total - $paidAmount,
            'payments' => $payments,
            'histories' => $invoice->relationLoaded('histories')
                ? $invoice->histories->sortByDesc('created_at')->values()
                : $invoice->histories()->with('user')->orderBy('created_at', 'desc')->get(),
            'reference' => $invoice->reference,
            'date' => $createdAt->getTimestamp(),
            'devise_code' => optional($cabinet->city)->country->code ?? null,
            'payment_type' => $invoice->payment_type,
            'documents_count' => $invoice->documents_count ?? $invoice->documents()->count(),
            'data' => [
                'BillToCity' => optional($cabinet->city)->name,
                'BillToCompany' => $cabinet->name,
                'BillToCountry' => optional($cabinet->city)->country->name ?? null,
                'BillToName' => $cabinet->name,
                'BillToStreet1' => $cabinet->address,
            ],
        ], $couponData);
    }

    private function invoiceTypeLabel(Invoice $invoice)
    {
        $types = $this->invoiceTypeLabels($invoice);
        return count($types) > 0 ? implode(', ', $types) : null;
    }

    private function invoiceTypeLabels(Invoice $invoice)
    {
        $types = [];
        $invoiceLines = $invoice->relationLoaded('invoiceLines')
            ? $invoice->invoiceLines
            : $invoice->invoiceLines()->get();

        foreach ($invoiceLines as $line) {
            if ($line->category === 'offer') {
                $types[] = 'Abonnement';
                continue;
            }

            if ($line->category === 'pack') {
                $pack = Pack::find($line->product_id);
                $text = strtolower(
                    trim(
                        (optional($pack)->name ?? '') . ' ' .
                        (optional($pack)->unit ?? '') . ' ' .
                        (optional(optional($pack)->packObject)->name ?? '')
                    )
                );

                if (strpos($text, 'sms') !== false) {
                    $types[] = 'Pack SMS';
                } elseif (strpos($text, 'stockage') !== false || strpos($text, 'storage') !== false) {
                    $types[] = 'Stockage';
                } else {
                    $types[] = 'Pack';
                }
            }
        }

        return array_values(array_unique($types));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    public function paginate($items, $perPage = 5, $page = null, $options = [])
    {
        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);
        $items = $items instanceof SupportCollection ? $items : SupportCollection::make($items);
        return new LengthAwarePaginator($items->forPage($page, $perPage)->values(), $items->count(), $perPage, $page, $options);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{cabinet_id}/invoices/{id}",
     *   tags={"BACKOFFICE"},
     *   summary="Get invoice by id",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param string $cabinet_id
     * @param string $id
     */
    public function invoiceById($cabinet_id, $id)
    {
        $invoice = Invoice::where(['id' => $id, 'cabinet_id' => $cabinet_id])->first();
        if (!$invoice) {
            return ResponseBuilder::asError()->withMessage('Invoice not found')->build();
        }
        return ResponseBuilder::asSuccess()->withData($this->toArray($invoice))->build();
    }

    /**
     * @OA\Post(
     *   path="/api/backoffice/cabinets/{cabinet_id}/invoices/{id}",
     *   summary="update cabinet invoice",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Bill object",
     *         @OA\JsonContent(ref="#/components/schemas/CabinetRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param string $cabinet_id
     * @param string $id
     * @param Request $request
     */
    public function update(Request $request, $cabinet_id, $id)
    {

        $rules = [
            'payment_type' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($request->documents > 0) {
            for ($x = 0; $x < $request->documents; $x++) {
                $rulesDocument = [
                    'documents_file_' . $x => 'mimes:pdf,doc,docx,xls,xlsx,xlt,png,jpeg,jpg,dcm,DCM',
                    'documents_file_name_' . $x => 'string',
                    'documents_size_' . $x => 'numeric|max:10485760',
                ];
                $v = Validator::make($request->all(), $rulesDocument);
                if ($v->fails()) {
                    return ResponseBuilder::error(422, [], $v->errors()->messages());
                }
            }
        }

        $invoice = Invoice::find($id);
        if ($invoice) {
            $invoice->update([
                'payment_type' => $request->payment_type
            ]);

            \App\Models\Central\InvoiceHistory::create([
                'invoice_id' => $id,
                'user_id' => auth()->id(),
                'action' => 'Modification de facture',
                'details' => "Nouveau mode de paiement: " . $request->payment_type
            ]);

            if ($request->documents > 0) {
                for ($x = 0; $x < $request->documents; $x++) {
                    $document_creator = new CreateDocument($id, $request, $x);
                    $result = $document_creator->execute();
                }
            }

            return ResponseBuilder::asSuccess()->withData($invoice)->build();
        } else {
            return ResponseBuilder::asError(422)->withMessage("invalid_id")->build();
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/invoices/offers/{cabinet_id}",
     *   summary="List offers asigned to cabinet",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(name="cabinet_id",in="path",required=true,description="Cabinet id"),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $cabinet_id
     * @return Response
     */
    public function listOffers($cabinet_id): Response
    {
        $cabinet = Cabinet::find($cabinet_id);
        if ($cabinet) {
            $offers = Offer::whereIn('id', Subscription::where('cabinet_id', $cabinet->id)->distinct()->get(['offer_id']))->orderBy('created_at', 'asc')->with('prices')
                ->get(['id', 'name']);
            return ResponseBuilder::asSuccess()->withData($offers)->build();
        }
        return ResponseBuilder::asSuccess()->withData([])->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/bills/packs/{cabinet_id}",
     *   summary="List packs",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(name="cabinet_id",in="path",required=true,description="Cabinet id"),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $cabinet_id
     * @return Response
     */
    public function listPacks($cabinet_id): Response
    {
        $cabinet = Cabinet::find($cabinet_id);
        if ($cabinet) {
            $packs = Pack::whereIn('id', SubscriptionPack::where('cabinet_id', $cabinet->id)->distinct()->get(['pack_id']))->orderBy('created_at', 'asc')->get(['id', 'name', 'price']);
            return ResponseBuilder::asSuccess()->withData($packs)->build();
        }
        return ResponseBuilder::asSuccess()->withData([])->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/bills/coupons/{cabinet_id}",
     *   summary="List coupons",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(name="cabinet_id",in="path",required=true,description="Cabinet id"),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $cabinet_id
     * @return Response
     */
    public function listCoupons($cabinet_id): Response
    {
        $cabinet = Cabinet::find($cabinet_id);
        if ($cabinet) {
            $coupons = Coupon::whereIn('id', Invoice::where('cabinet_id', $cabinet->id)->distinct()->get(['coupon_id']))->orderBy('created_at', 'asc')->get(['id', 'code']);
            return ResponseBuilder::asSuccess()->withData($coupons)->build();
        }
        return ResponseBuilder::asSuccess()->withData([])->build();

    }
}
