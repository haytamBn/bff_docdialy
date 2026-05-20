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
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Central\Payment;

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
        $this->middleware('permission:invoices-list', ['only' => ['index', 'invoiceById', 'listOffers', 'listPacks', 'listCoupons']]);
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
        $invoices = Invoice::where(['cabinet_id' => $id, 'status' => 'paid']);
        $listInvoices = [];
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

        foreach ($invoices->orderBy($order_by, $order)->get() as $invoice) {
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

        $invoices = $this->paginate($listInvoices, $offset, $page);
        $totalData["total"] = $totalData["total_packs"] + $totalData["total_offers"];
        $data = array_merge($invoices->toArray(), ['order_by' => $order_by, 'order' => $order, "total_general" => $totalData]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function globalIndex(Request $request)
    {
        $offset = $request->query('offset', 1);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $invoices = Invoice::with(['cabinet', 'payments']);

        if ($request->has('status') && $request->filled('status')) {
            $invoices->where('status', $request->status);
        }
        
        if ($request->has('payment_type') && $request->filled('payment_type')) {
            $invoices->where('payment_type', $request->payment_type);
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

        if ($request->has('keyword') && $request->filled('keyword')) {
            $keyword = "%" . $request->keyword . "%";
            $invoices->where(function($q) use ($keyword) {
                $q->where('reference', 'ILIKE', $keyword)
                  ->orWhereHas('cabinet', function($q2) use ($keyword) {
                      $q2->where('name', 'ILIKE', $keyword);
                  });
            });
        }
        
        // Handle 'type' filter: The type is related to invoiceLines
        if ($request->has('type') && $request->filled('type')) {
            $invoices->whereHas('invoiceLines', function($q) use ($request) {
                $q->where('category', $request->type);
            });
        }

        $listInvoices = [];
        foreach ($invoices->orderBy($order_by, $order)->get() as $invoice) {
            $listInvoices[] = $this->toArray($invoice);
        }

        $paginated = $this->paginate($listInvoices, $offset, $page);
        $data = array_merge($paginated->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function dashboard(Request $request)
    {
        $invoices = Invoice::all();
        $totalFacture = $invoices->sum('total');
        $totalEncaisse = Payment::sum('amount');
        
        $montantEnAttente = 0;
        $montantEnRetard = 0;
        
        foreach ($invoices as $invoice) {
            $paid = $invoice->payments()->sum('amount');
            $remaining = $invoice->total - $paid;
            if ($remaining > 0) {
                if ($invoice->status === 'overdue' || ($invoice->due_date && \Carbon\Carbon::parse($invoice->due_date)->startOfDay()->isPast())) {
                    $montantEnRetard += $remaining;
                } else {
                    $montantEnAttente += $remaining;
                }
            }
        }
        
        return ResponseBuilder::asSuccess()->withData([
            'total_facture' => $totalFacture,
            'total_encaisse' => $totalEncaisse,
            'montant_en_attente' => $montantEnAttente,
            'montant_en_retard' => $montantEnRetard
        ])->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Invoice $invoice)
    {
        $invoiceLines = $invoice->invoiceLines;
        $cabinet = $invoice->cabinet;
        $offers = [];
        $packs = [];
        foreach ($invoiceLines as $invoiceLine) {
            if ($invoiceLine->category === 'offer') {
                $offer = Offer::find($invoiceLine->product_id);
                if ($offer) {
                    $offers[] = [
                        'id' => $invoiceLine->id,
                        'cabinet_id' => $invoiceLine->cabinet_id,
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
                        'cabinet_id' => $invoiceLine->cabinet_id,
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
                            'pack_object' => $pack->packObject->name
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
                "coupon_code" => $coupon->code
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
            'status' => $invoice->status,
            'due_date' => $invoice->due_date,
            'paid_amount' => $invoice->payments()->sum('amount'),
            'remaining_amount' => $invoice->total - $invoice->payments()->sum('amount'),
            'payments' => $invoice->payments,
            'histories' => $invoice->histories()->with('user')->orderBy('created_at', 'desc')->get(),
            'reference' => $invoice->reference,
            'date' => $createdAt->getTimestamp(),
            'devise_code' => optional($cabinet->city)->country->code ?? null,
            'payment_type' => $invoice->payment_type,
            'documents_count' => $invoice->documents()->count(),
            'data' => [
                'BillToCity' => optional($cabinet->city)->name,
                'BillToCompany' => $cabinet->name,
                'BillToCountry' => optional($cabinet->city)->country->name ?? null,
                'BillToName' => $cabinet->name,
                'BillToStreet1' => $cabinet->address,
            ],
        ], $couponData);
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
