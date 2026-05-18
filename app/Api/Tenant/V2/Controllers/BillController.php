<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Allowance;
use App\Appointment; 
use App\Bill;
use App\BillDetail;
use App\BillPayment;
use App\Consultation;
use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class BillController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Facture de Consultation",
 *     description="API Endpoints of BillControllers"
 * )
 */
class BillController extends Controller
{
    /**
     * Controller Constructor.
     *
     */
    public function __construct()
    {
        //
    }

    /**
     * BillDetail toArray
     */
    public function billDetailstoArray(BillDetail $billDetail): array
    {

        return [
            'category' => $billDetail->category,
            'product_id' => $billDetail->product_id,
            'bill_id' => $billDetail->bill_id,
            'price' => $billDetail->price,
            'name' => $billDetail->name,
            'duration' => $billDetail->duration,
            'color' => $billDetail->color,
            'isRemote' => $billDetail->isRemote,
            'isControle' => $billDetail->isControle,
            'prepaid' => $billDetail->prepaid,
            'isModifiable' => $billDetail->isModifiable,
            'isActive' => $billDetail->isActive,
            'isDefault' => $billDetail->isDefault,
            'bookOnline' => $billDetail->bookOnline,
            'isAtHome' => $billDetail->isAtHome,
            'medical_benefit_name' => $billDetail->medical_benefit_name,
            'discount' => $billDetail->discount,
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/bills",
     *   summary="list all bills",
     *   tags={"Consultations"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return Response
     */
    public function index(Request $request): Response
    {
        $isArchived = $request->get('isArchived', false);
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $user = Auth::user();
        if ($request->has('patient') || $order_by === 'patient') {
            $bills = Bill::join('consultations', 'consultations.id', 'bills.consultation_id')
                ->join('patients', 'patients.id', 'consultations.patient_id')
                ->join('appointments', 'appointments.id', 'consultations.appointment_id')
                ->join('appointment_types', 'appointment_types.id', 'appointments.type_id')
                ->where(
                    DB::raw("CONCAT(patients.first_name, ' ', patients.last_name)"),
                    'ILIKE',
                    "%" . $request->patient . "%"
                );

            $bills = $bills->where('bills.isArchived', $isArchived);
        } else {
            $bills = Bill::join('consultations', 'consultations.id', 'bills.consultation_id')
                ->join('patients', 'patients.id', 'consultations.patient_id')
                ->join('appointments', 'appointments.id', 'consultations.appointment_id')
                ->join('appointment_types', 'appointment_types.id', 'appointments.type_id');

            $bills = $bills->where('bills.isArchived', $isArchived);
        }

        if ($request->has('appointment_type_id') && $request->filled('appointment_type_id')) {
            $bills = $bills->where('appointment_types.id', $request->appointment_type_id);
        }

        if ($request->has('status')) {
            $bills = $bills->where('bills.status', $request->status);
        }

        if ($request->has('reference')) {
            if ($request->reference === 'draft') {
                $bills = $bills->where('bills.draft_mode', 1);
            } else {
                $bills = $bills->where('bills.reference', 'ILIKE', "%" . $request->reference . "%")->where('bills.draft_mode', 0);
            }


        } else {
            $bills = $bills->where('bills.draft_mode', 0);
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->toDateString();
            $end_date = Carbon::createFromTimestamp($request->end_date)->toDateString();
            $bills = $bills->whereDate('bills.created_at', '>=', $start_date)->whereDate('bills.created_at', '<=', $end_date);
        }

        if ($user->isDoctor) {
            $childs = $user->childs->pluck('id')->toArray();
            $childs[] = Auth::id();
            $bills->whereIn('consultations.doctor_id', $childs);
        } else {
            $parents = $user->parents->pluck('id')->toArray();
            $bills->whereIn('consultations.doctor_id', $parents);
        }
        $correctOrderBy = ($order_by === 'patient') ? 'patients.first_name' : 'bills.' . $order_by;
        $bills = $bills->orderBy($correctOrderBy, $order);

        $listBills = $bills->paginate($offset, ['bills.*'], 'page', $page);
        foreach ($listBills as $key => $bill) {
            $listBills[$key] = $this->toArray($bill);
        }

        $data = array_merge($listBills->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Bill toArray.
     */
    public function toArray(Bill $bill): array
    {

        $consultationDetail = $bill->consultation;
        $allowances = [];
        $consultation = [];
        $bill_payments = [];

        if ($bill->billDetails->isNotEmpty()) {
            foreach ($bill->billDetails as $billDetail) {
                if ($billDetail->category === 'allowance') {
                    $allowance = Allowance::withTrashed()->where('id', $billDetail->product_id)->first();
                    if ($allowance) {
                        $allowances[] = [
                            'id' => $allowance->id,
                            'quantity' => $billDetail->quantity ?: 1,
                            'name' => $billDetail->name ?: $allowance->name,
                            //'price' => $billDetail->price ?: $allowance->price,
                            'price' => $billDetail->price,
                            'discount' => $billDetail->discount ,
                        ];
                    }

                }
                if ($billDetail->category === 'appointment_type') {
                    $consultation = [
                        'name' => $billDetail->name ?: $bill->consultation->appointment->type->name,
                        'quantity' => $billDetail->quantity ?: 1,
                        'price' => $billDetail->price,
                        //'price' => $bill->consultation->appointment->type->price,
                        'discount' => $billDetail->discount ,
                    ];
                }
                // $details[] = $this->billDetailstoArray($billDetail);
            }
        }

        if ($bill->billPayments->isNotEmpty()) {
            foreach ($bill->billPayments as $billPayment) {
                $bill_payments[] = [
                    'id' => $billPayment->id,
                    'payment_method' => $billPayment->payment_method,
                    'payment_reference' => $billPayment->payment_reference,
                    'total_paid' => $billPayment->total_paid,
                    'created_at' => Carbon::parse($billPayment->created_at)->timestamp
                ];
            }
        }


        $data = [
            'id' => $bill->id,
            'appointment_id' => $bill->appointment_id,
            'appointment_type_id' => $bill->consultation && $bill->consultation->appointment && $bill->consultation->appointment->type ? $bill->consultation->appointment->type->id : null,
            'consultation_id' => $bill->consultation_id,
            'consultation' => $consultation,
            'patient' => $consultationDetail->patient->first_name . ' ' . $consultationDetail->patient->last_name,
            'organization_name' => $consultationDetail->patient->organization->name ?? null,
            'reference' => $bill->reference,
            'status' => $bill->status,
            'discount' => $bill->discount,
            'total' => $bill->total,
            'payment_method' => $bill->payment_method,
            'payment_reference' => $bill->payment_reference,
            'bill_payments' => $bill_payments,
            'allowances' => $allowances,
            'isArchived' => $bill->isArchived,
            'created_at' => Carbon::parse($bill->created_at)->timestamp,
            'updated_at' => Carbon::parse($bill->updated_at)->timestamp,
        ];

        return $data;
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/bills/calculate_or_create/{consultation_id}",
     *   summary="create an initial pending bill precalculated in the backend",
     *   tags={"Bill"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $consultation_id
     * @param Request $request
     */
    public function calculateOrCreate($consultation_id)
    {
        // create an initial pending bill precalculated in the backend

        $consultation = Consultation::find($consultation_id);

        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found');
        }

        $bill = Bill::firstWhere('consultation_id', $consultation_id);

        if ($bill && $bill->reference !== 'saved_in_draft_mode') {
            $allowanceIds = $consultation->allowances->pluck('id');
            $deletedBillDetails=BillDetail::where('bill_id',$bill->id)->where('category' , 'allowance')->whereNotIn('product_id', $allowanceIds);
            if($deletedBillDetails){
                $deletedBillDetails->delete();
            }
            foreach ($consultation->allowances as $allowance) {
                $billLigne=BillDetail::where([
                    ['bill_id',$bill->id],
                    ['category' , 'allowance'],
                    ['product_id' , $allowance->id]
                ])->first();
                if(!$billLigne){
                    $allowancePrice = $allowance->price ?: 0;
                    $allowanceName = $allowance->name ?: NULL;
                    $bill->billDetails()->create([
                        'category' => 'allowance',
                        'product_id' => $allowance->id,
                        'price' => $allowancePrice,
                        'name' => $allowanceName,
                        'active' => $allowance->active,
                    ]);
                }
            }
            $total=0;
            foreach ($bill->Billdetails as $billdetail){
                $total += $billdetail->price;
            }
            $bill->total=$total;
            $bill->save();
            return ResponseBuilder::success($this->toArray($bill));


        }
        else
        {
            if ($bill && $bill->reference === 'saved_in_draft_mode') {
                $bill->delete();
            }
            $bill = new Bill();
            $bill->appointment_id = $consultation->appointment_id;
            $bill->consultation_id = $consultation_id;

            if ($bill->save()) {
                $appointementPrice = $consultation->appointment->type->price ?: 0;
                $appointementName = $consultation->appointment->type->name ?: NULL;
                $appointementColor = $consultation->appointment->type->color ?: NULL;
                $appointementDuration = $consultation->appointment->type->duration ?: 0;
                $total = $appointementPrice;
                $bill->billDetails()->create([
                    'category' => 'appointment_type',
                    'product_id' => $consultation->appointment->type->id,
                    'bill_id' => $bill->id,
                    'price' => $appointementPrice,
                    'name' => $appointementName,
                    'color' => $appointementColor,
                    'duration' => $appointementDuration,
                    'isRemote' => $consultation->appointment->type->isRemote,
                    'isControle' => $consultation->appointment->type->isControle,
                    'prepaid' => $consultation->appointment->type->prepaid,
                    'isModifiable' => $consultation->appointment->type->isModifiable,
                    'isActive' => $consultation->appointment->type->isActive,
                    'isDefault' => $consultation->appointment->type->isDefault,
                    'bookOnline' => $consultation->appointment->type->bookOnline,
                    'isAtHome' => $consultation->appointment->type->isAtHome,
                ]);

                foreach ($consultation->allowances as $allowance) {
                    $allowancePrice = $allowance->price ?: 0;
                    $allowanceName = $allowance->name ?: NULL;
                    $bill->billDetails()->create([
                        'category' => 'allowance',
                        'product_id' => $allowance->id,
                        'price' => $allowancePrice,
                        'name' => $allowanceName,
                        'active' => $allowance->active,
                    ]);

                    $total += $allowancePrice;
                }

                $bill->total = $total;
                $bill->discount = 0;
                $bill->reference = generateReferenceFromNomenclature($bill);
                $bill->save();
                return ResponseBuilder::success($this->toArray($bill));
            }
        }
        return ResponseBuilder::asError(500)->withMessage('an error happened while saving the bill record.')->build();

    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/bills/",
     *   summary="Add bill from given calculations.",
     *   tags={"Bill"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="bill object",
     *         @OA\JsonContent(ref="#/components/schemas/BillStoreRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $consultation_id
     * @param Request $request
     */
    public function store(Request $request)
    {

        $rules = [
            'consultation_id' => 'required|numeric',
            'consultation' => 'array',
            'allowances' => 'array',
            'discount' => 'numeric|min:0',
            'total' => 'numeric|min:0',
        ];
        if (!empty($request->consultation)) {
            $rules['consultation.id'] = 'required|numeric';
            $rules['consultation.appointment_type_id'] = 'required|numeric';
            $rules['consultation.price'] = 'required|numeric|min:0';
        }
        if (!empty($request->allowances)) {
            $rules['allowances.*.id'] = 'required|numeric';
            $rules['allowances.*.price'] = 'required|numeric|min:0';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $consultation = Consultation::find($request->consultation_id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation_not_found');
        }
        if (!$consultation->bill) {
            return ResponseBuilder::asError(401)->withMessage('This consultation is not invoiced ')->build();
        }
        $bill = Bill::firstWhere('consultation_id', $consultation->id);
        if ($bill) {
            return ResponseBuilder::asSuccess()->withData($this->toArray($bill))->withMessage('already invoiced')->build();
        }
        $bill = new Bill();
        $bill->appointment_id = $consultation->appointment_id;
        $bill->consultation_id = $consultation->id;

        if ($bill->save()) {
            $consultationData = $request->consultation;
            $bill->billDetails()->create([
                'category' => 'appointment_type',
                'product_id' => $consultation->appointment->type->id,
                'bill_id' => $bill->id,
                'price' => $consultationData['price'],
            ]);

            $bill->discount = $request->discount;
            $bill->total = $request->total;
            $bill->save();

            foreach ($request->allowances as $allowanceObject) {
                $bill->billDetails()->create([
                    'category' => 'allowance',
                    'product_id' => $allowanceObject['id'],
                    'price' => $allowanceObject['price'],
                ]);
            }

            generateReferenceFromNomenclature($bill);
            return ResponseBuilder::success($this->toArray($bill));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param Bill $bill
     * @return Bill
     */
    public function show(Bill $bill)
    {
        return $bill;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param Bill $bill
     * @return Bill
     */
    public function destroy(Bill $bill)
    {
        //
        return $bill;
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/bills/export",
     *     summary="Get bills file",
     *     tags={"Consultations"},
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function exportExcel(Request $request)
    {
        $isArchived = $request->get('isArchived', false);

        $tenant_id = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenant_id);
        $lang = $cabinet->apps_lang;
        App::setLocale($lang);
        $user = Auth::user();

        if ($request->filled('patient')) {
            $bills = Bill::join('consultations', 'consultations.id', 'bills.consultation_id')
                ->join('patients', 'patients.id', 'consultations.patient_id')
                ->join('appointments', 'appointments.id', 'consultations.appointment_id')
                ->join('appointment_types', 'appointment_types.id', 'appointments.type_id')
                ->where(
                    DB::raw("CONCAT(patients.first_name, ' ', patients.last_name)"),
                    'ILIKE',
                    "%" . $request->patient . "%"
                );

            $bills = $bills->where('bills.isArchived', $isArchived);
        } else {
            $bills = Bill::join('consultations', 'consultations.id', 'bills.consultation_id')
                ->join('patients', 'patients.id', 'consultations.patient_id')
                ->join('appointments', 'appointments.id', 'consultations.appointment_id')
                ->join('appointment_types', 'appointment_types.id', 'appointments.type_id');

            $bills = $bills->where('bills.isArchived', $isArchived);
        }

        if ($request->has('appointment_type_id') && $request->filled('appointment_type_id')) {
            $bills = $bills->where('appointment_types.id', $request->appointment_type_id);
        }

        if ($request->filled('status')) {
            $bills = $bills->where('bills.status', $request->status);
        }

        if ($request->filled('reference')) {
            if ($request->reference === 'draft') {
                $bills = $bills->where('bills.draft_mode', 1);
            } else {
                $bills = $bills->where('bills.reference', 'ILIKE', "%" . $request->reference . "%")->where('bills.draft_mode', 0);
            }
        } else {
            $bills = $bills->where('bills.draft_mode', 0);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->toDateString();
            $end_date = Carbon::createFromTimestamp($request->end_date)->toDateString();
            $bills = $bills->whereDate('bills.created_at', '>=', $start_date)->whereDate('bills.created_at', '<=', $end_date);
        }

        if ($user->isDoctor) {
            $childs = $user->childs->pluck('id')->toArray();
            $childs[] = Auth::id();
            $bills->whereIn('consultations.doctor_id', $childs);
        } else {
            $parents = $user->parents->pluck('id')->toArray();
            $bills->whereIn('consultations.doctor_id', $parents);
        }

        $listBills = [];

        foreach ($bills->get('bills.*') as $bill) {
            $consultationDetail = $bill->consultation;
            $allowances = [];
            $consultation = [];
            $rest = 0;

            if ($bill->billDetails->isNotEmpty()) {
                foreach ($bill->billDetails as $billDetail) {
                    if ($billDetail->category === 'allowance') {
                        $allowance = Allowance::withTrashed()->where('id', $billDetail->product_id)->first();
                        if ($allowance) {
                            $allowances[] = [
                                __('excel.label') => $billDetail->name ?: $allowance->name,
                                __('excel.price') => $billDetail->price,
                            ];
                        }

                    }
                    if ($billDetail->category === 'appointment_type') {
                        $consultation = [
                            __('excel.label') => $billDetail->name ?: $bill->consultation->appointment->type->name,
                            __('excel.price') => $billDetail->price,
                        ];
                    }
                }
            }

            if (!is_null($bill->billPayments)) {
                $rest = $bill->total - $bill->billPayments->reduce(function ($carry, $item) {
                        return $carry + (float)$item->total_paid;
                    }, 0);
            }


            $rData = [
                'id' => $bill->id,
                'doctor_name' => optional($consultationDetail->doctor)->first_name . ' ' . optional($consultationDetail->doctor)->last_name,
                'consultation' => json_encode($consultation, JSON_UNESCAPED_UNICODE),
                'patient' => $consultationDetail->patient->first_name . ' ' . $consultationDetail->patient->last_name,
                'organization_name' => $consultationDetail->patient->organization->name ?? null,
                'reference' => $bill->reference,
                'status' => $bill->status,
                'total' => $bill->total,
                'rest' => $rest,
                'allowances' => json_encode($allowances, JSON_UNESCAPED_UNICODE),
                'payment_method' => $bill->payment_method,
                'payment_reference' => $bill->payment_reference,
                'created_at' => $bill->created_at,
                'updated_at' => $bill->updated_at,
                'last_visit' =>  $consultationDetail->patient->lastVisit ? Carbon::createFromTimestamp($consultationDetail->patient->lastVisit)->format('d/m/y') : null,


            ];
            $listBills[] = $rData;
        }

        $data = $listBills;
        if (count($data) != 0) {
            $path = $this->excel_generator($data, $cabinet->name);
            return ResponseBuilder::success(['url' => $path]);
        }
        return ResponseBuilder::success(['url' => $data]);
    }

    public function excel_generator($data, $cabinet_name)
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

        $spreadsheet->createSheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Honoraires');

        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);

        $excel_name = 'factures-' . $cabinet_name . '.xlsx';
        $tenant_id = tenant('id');
        $s3Directory = $tenant_id . '-excel';
        $filePath = "{$s3Directory}/{$excel_name}";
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

    function header(Worksheet $sheet, array $styleArray1)
    {
        $sheet->setCellValue('A1', __('excel.bill_number'));
        $sheet->setCellValue('B1', __('excel.doctor_name'));
        $sheet->setCellValue('C1', __('excel.patient'));
        $sheet->setCellValue('D1', __('excel.last_visit'));
        $sheet->setCellValue('E1', __('excel.organisation'));
        $sheet->setCellValue('F1', __('excel.date'));
        $sheet->setCellValue('G1', __('excel.total'));
        $sheet->setCellValue('H1', __('excel.rest'));
        $sheet->setCellValue('I1', __('excel.payment_method'));
        $sheet->setCellValue('J1', __('excel.payment_reference'));
        $sheet->setCellValue('K1', __('excel.status'));
        $sheet->setCellValue('L1', __('excel.allowance'));
        $sheet->setCellValue('M1', __('excel.consultation'));


        $sheet->getStyle('A1:M1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'M1')->applyFromArray($styleArray1);

        foreach (range('A', 'M') as $columnID) {
            $sheet->getColumnDimension($columnID)
                ->setAutoSize(true);
        }

    }

    function body(Worksheet $sheet, int $i, $data)
    {
        $date = $data['updated_at']->format('d/m/Y');
        $sheet->setCellValue('A' . $i, '' . $data['reference']);
        $sheet->setCellValue('B' . $i, '' . $data['doctor_name']);
        $sheet->setCellValue('C' . $i, '' . $data['patient']);
        $sheet->setCellValue('D' . $i, $data['last_visit']);
        $sheet->setCellValue('E' . $i, $data['organization_name']);
        $sheet->setCellValue('F' . $i, $date);
        $sheet->setCellValue('G' . $i, '' . $data['total']);
        $sheet->setCellValue('H' . $i, '' . $data['rest']);
        $sheet->setCellValue('I' . $i, __('excel.' . $data['payment_method']));
        $sheet->setCellValue('J' . $i, '' . $data['payment_reference']);
        $sheet->setCellValue('K' . $i, __('excel.' . $data['status']));
        $sheet->setCellValue('L' . $i, $data['allowances']);
        $sheet->setCellValue('M' . $i, $data['consultation']);
        


        $sheet->getStyle('A' . $i . ':' . 'M' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenant/bills/payments/{id}",
     *   summary="Delete a bill payment",
     *   tags={"Bill"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="bill payment id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function deletePayment(int $id): Response
    {
        $payment = BillPayment::find($id);
        if ($payment) {
            $bill = Bill::find($payment->bill_id);
            $payment->delete();
            if ($bill->status === 'paid') {
                $bill->status = 'partial_payment';
                $bill->save();
            }
            return ResponseBuilder::success();
        }
        return ResponseBuilder::asError(404)->withMessage('payment_not_found')->build();
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/bills/payments/{id}",
     *   summary="update a bill payment",
     *   tags={"Bill"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="bill payment id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function updatePayment(int $id, Request $request): Response
    {
//        if (!$user->isDoctor) {
//            return ResponseBuilder::asError(401)->withMessage('You are not a doctor!')->build();
//        }

        $billPayment = BillPayment::find($id);
        if ($billPayment) {
            $bill = Bill::find($billPayment->bill_id);
            $total_paid = BillPayment::where('id', '!=', $billPayment->id)->where('bill_id', $bill->id)->sum('total_paid');
            if ($request->has('total_paid') && ($total_paid + $request->total_paid) > $bill->total) {
                return ResponseBuilder::asError(422)->withMessage('total_paid_greater_than_invoiced')->build();
            }

            if (($total_paid + $request->total_paid) < $bill->total && $bill->status === 'paid') {
                $bill->status = 'partial_payment';
                $bill->save();
            } elseif (($total_paid + $request->total_paid) == $bill->total && $bill->status === 'partial_payment') {
                $bill->status = 'paid';
                $bill->save();
            }
            $billPayment->update($request->all());
            $billPayment->save();
            return ResponseBuilder::success($this->billPaymentToArray($billPayment));
        } else {
            return ResponseBuilder::asError(404)->withMessage('payment_not_found')->build();
        }
    }

    /**
     * @OA\Put(
     *   path="/api/tenant/bills/{id}",
     *   summary="update bill (only discount and total for now).",
     *   tags={"Bill"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="bill id"
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="bill object",
     *         @OA\JsonContent(ref="#/components/schemas/BillUpdateRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @param Request $request
     * @return Response
     */
    public function update(int $id, Request $request): Response
    {
        $rules = [
            'consultation' => 'array',
            'allowances' => 'array',
            'discount' => 'numeric|min:0',
            'total' => 'numeric|min:0',
            'created_at' => 'numeric',
            'status' => 'string|in:pending,canceled,paid,partial_payment',
            'isArchived' => 'bool',
        ];
        if (!empty($request->get('consultation', []))) {
            $rules['consultation.id'] = 'required|numeric';
            $rules['consultation.appointment_type_id'] = 'required|numeric';
            $rules['consultation.price'] = 'required|numeric';
            $rules['consultation.discount'] = 'numeric|min:0';
        }
        if (!empty($request->get('allowances', []))) {
            $rules['allowances.*.price'] = 'required|numeric';
            $rules['allowances.*.quantity'] = 'numeric|min:1';
            $rules['allowances.*.discount'] = 'numeric|min:0';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $bill = Bill::find($id);
        $status_bill = $bill->status;
        if (!$bill) {
            return ResponseBuilder::asError(404)->withMessage('bill_not_found')->build();
        }
        if ($request->get('allowances') !== NULL) {
            BillDetail::where([
                ['bill_id', $id],
                ['category', 'allowance']
            ])->delete();
            $ids = collect($request->get('allowances', []))
                ->pluck('id')
                ->toArray();

            if ($bill->consultation) {
                $bill->consultation->allowances()->sync($ids);
            }

        }
        $billDetails = BillDetail::where([
            ['bill_id', $id]
        ])->get();
        foreach ($billDetails as $billDetail) {
            if (!empty($request->get('consultation', []))) {
                $discount=array_key_exists('discount', $request->get('consultation')) ? $request->get('consultation')['discount']: 0;
                if ($billDetail->category === 'appointment_type') {
                    $billDetail->price = $request->get('consultation')['price']- $discount;
                    $billDetail->discount = $discount;
                    $billDetail->save();
                }
            }
            if (!empty($request->get('allowances', []))) {
                foreach ($request->get('allowances') as $allowance) {
                    $discount=array_key_exists('discount', $allowance) ? $allowance['discount']: 0;
                    $allowance_table = Allowance::withTrashed()->where('id', $allowance['id'])->first();
                    $newBillDetail = new BillDetail;
                    $newBillDetail->price = $allowance['price'] ;
                    $newBillDetail->quantity = array_key_exists('quantity', $allowance) ? $allowance['quantity']: 1;
                    $newBillDetail->name = $allowance_table->name;
                    $newBillDetail->category = 'allowance';
                    $newBillDetail->bill_id = $id;
                    $newBillDetail->product_id = $allowance['id'];
                    $newBillDetail->discount = $discount;
                    $newBillDetail->save();
                }
            }
        }

        if ($request->has('created_at')) {
            $bill->created_at = Carbon::createFromTimestamp($request->created_at);
        }
        $bill->fill($request->except(['created_at']));

        //$bill->update($request->all());
        $total_paid = BillPayment::where('bill_id', $bill->id)->sum('total_paid');
        if ($request->has('total_paid') && $request->total_paid !== "" && ($total_paid + $request->total_paid) > $bill->total) {
            return ResponseBuilder::asError(422)->withMessage('total_paid_greater_than_invoiced')->build();
        }

        if ($total_paid < $bill->total && $request->status === 'paid') {
            $payment = new BillPayment();
            $payment->bill_id = $bill->id;
            $payment->total_paid = $bill->total - $total_paid;
            $payment->payment_method = $bill->payment_method;
            $payment->payment_reference = $bill->payment_reference;
            $payment->save();
        } elseif ($total_paid < $bill->total && $bill->status === 'partial_payment') {
            if ($request->has('total_paid') && $request->total_paid !== "") {
                $payment = new BillPayment();
                $payment->bill_id = $bill->id;
                $payment->total_paid = $request->total_paid;
                $payment->payment_method = $bill->payment_method;
                $payment->payment_reference = $bill->payment_reference;
                $payment->save();
                $total_paid = BillPayment::where('bill_id', $bill->id)->sum('total_paid');
                if ($total_paid >= $bill->total) {
                    $bill->status = 'paid';
                }
            }
        }


        $bill->isArchived = $request->get('isArchived', $bill->isArchived);
        if ($bill->save()) {
            return ResponseBuilder::asSuccess(200)->withData($this->toArray($bill))->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an Error happened while saving the bill record.')->build();

    }

    /**
     * BillDetail toArray
     */
    public function billPaymentToArray(BillPayment $billPayment): array
    {

        return [
            'total_paid' => $billPayment->total_paid,
            'payment_method' => $billPayment->payment_method,
            'payment_reference' => $billPayment->payment_reference,
        ];
    }
}
