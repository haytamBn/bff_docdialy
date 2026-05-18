<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\PackPurchaseMailJob;
use App\Jobs\SubscriptionPurchaseMailJob;
use App\Models\Central\Cabinet;
use App\Models\Central\CmiPay;
use App\Models\Central\CmiResponse;
use App\Models\Central\Coupon;
use App\Models\Central\Invoice;
use App\Models\Central\InvoiceLine;
use App\Models\Central\Offer;
use App\Models\Central\OfferPrice;
use App\Models\Central\Pack;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use Auth;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

// use Illuminate\Support\Facades\Log;

/**
 * Class OffersController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Offers",
 *     description="API Endpoints of OffersControllers"
 * )
 */
class OffersController extends Controller
{

    private $consumption_teleconsultation = 0;

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/offers",
     *   summary="Get offers ",
     *   tags={"Offers", "list"},
     *
     *
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function offers(Request $request)
    {
        $offers = Offer::where('active', 1)->where('customized', 0)->orderBy('created_at', 'asc')
            ->get();
        $data = [];
        foreach ($offers as $offer) {
            $data[] = $this->offerToArray($offer);
        }
        return ResponseBuilder::success($data);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function offerToArray(Offer $offer)
    {
        $prices = [];
        foreach ($offer->prices as $price) {
            $prices[] = [
                'duration' => $price->duration,
                'price' => $price->price,
            ];
        }

        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            ['offer_id', $offer->id]
        ]);
        return [
            'id' => $offer->id,
            'name' => $offer->name,
            'prices' => $prices,
            'nbr_patients' => $offer->nbr_patients,
            'nbr_minutes_teleconsultation' => $offer->nbr_minutes_teleconsultation,
            'nbr_users' => $offer->nbr_users,
            'nbr_sms' => $offer->nbr_sms,
            'storage_size' => $offer->storage_size,
            'customized' => $offer->customized,
            'active' => $offer->active,
            'isCurrent' => $subscription ? true : false,
            'price' => $subscription ? $subscription->price : null
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/packs",
     *   summary="Get packs ",
     *   tags={"Packs", "Offers"},
     *
     *
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function packs(Request $request)
    {
        $packs = Pack::where('active', 1)->where('customized', 0)->get();
        $data = [];
        foreach ($packs as $pack) {
            $data[] = $this->packToArray($pack);
        }
        return ResponseBuilder::success($data);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function packToArray(Pack $pack)
    {
        return [
            'id' => $pack->id,
            'name' => $pack->name,
            'unit' => $pack->unit,
            'pack_limit' => $pack->pack_limit,
            'price' => $pack->price,
            'duration' => $pack->duration,
            'active' => $pack->active,
            'pack_object_id' => $pack->pack_object_id,
            'pack_object' => $pack->packObject->name,
        ];
    }

    public function storeInvoice(Request $request)
    {
        $doctor = Auth::user();
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        $tenantHost = $cabinet->domain;
        $rules = [
            'code' => 'string',
            'offers' => 'array',
            'offers.*.id' => 'numeric',
            'offers.*.duration' => 'numeric|min:0',
            'packs' => 'array',
            'packs.*.id' => 'numeric',
        ];

        $total = 0;
        $discount = 0;

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $invoice = new Invoice();
        $invoice->cabinet_id = $cabinet->id;
        $invoice->reference = date("Ymd") . '-' . $cabinet->id . '-' . date("His");
        $mail_data = [];
        $subscription_mail_data = [];


        if ($request->has('offers') && !empty($request->offers)) {
            $offers = $request->get('offers', [])[0];

            if ($offers['id']) {
                $invoice->save();
                $offer = Offer::find($offers['id']);
                //"category","product_id","price"
                $offerPrice = OfferPrice::firstWhere([
                    ['offer_id', $offer->id],
                    ['duration', $offers['duration']],
                ]);
                $invoiceLine = new InvoiceLine();
                $invoiceLine->invoice_id = $invoice->id;
                $invoiceLine->category = 'offer';
                $invoiceLine->product_id = $offer->id;
                $invoiceLine->duration = $offers['duration'];
                $invoiceLine->price = $offerPrice->price * $offers['duration'];
                $invoiceLine->save();
                $subscription_mail_data = [
                    'subscription_name' => $offer->name, 'subscription_price' => $invoiceLine->price
                ];
                $total = $total + ($offerPrice->price * $offers['duration']);
                $invoice->subtotal = $total;
                $invoice->total_tax = 0;
                $invoice->discount = 0;
                $invoice->total = $invoice->subtotal + $invoice->total_tax - $invoice->discount;

                $invoice->save();
            }
        }

        if ($request->has('packs') && !empty($request->packs)) {
            $invoice->save();
            $packs = $request->packs;
            foreach ($packs as $p) {
                $pack = Pack::find($p['id']);
                $invoiceLine = new InvoiceLine();
                $invoiceLine->invoice_id = $invoice->id;
                $invoiceLine->category = 'pack';
                $invoiceLine->product_id = $pack->id;

                $invoiceLine->price = $pack->price;
                $invoiceLine->save();
                $total = $total + $pack->price;
                $mail_data[] = ['pack_name' => $pack->name, 'pack_price' => $pack->price];
            }

            $invoice->subtotal = $total;
            $invoice->total_tax = 0;
            $invoice->discount = 0;
            $invoice->total = $invoice->subtotal + $invoice->total_tax - $invoice->discount;

            $invoice->save();
        }

        $current_timestamp = Carbon::now()->timestamp;

        $coupon = Coupon::firstWhere([
            ['code', $request->code],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ]);

        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        if ($coupon) {
            $coupon_used = Invoice::firstWhere([
                ['coupon_id', $coupon->id],
                ['cabinet_id', $cabinet->id],
                ['status', 'paid'],
            ]);
            if ($coupon_used) {
                return ResponseBuilder::asError(400)->withMessage('coupon_already_used')->build();
            }

            if ($coupon->limit > $coupon->counter) {
                if ($coupon->type === 'amount') {
                    $invoice->discount = $coupon->value;
                    $invoice->total = $invoice->subtotal + $invoice->total_tax - $invoice->discount;
                } else {
                    $invoice->discount = $total * $coupon->value / 100;
                    $invoice->total = $invoice->subtotal + $invoice->total_tax - $invoice->discount;
                }
            }
            $invoice->coupon_id = $coupon->id;
            $invoice->save();
        }

        //Step CMI
        if (App::environment('local')) {
            $appUrl = env('CMI_RES_BASE_URL');
        } else {
            $appUrl = $tenantHost;
        }
        if ($invoice && $invoice->total > 0) {
            $params = new CmiPay();
            $urlOKFAIL = 'https://' . $appUrl . '/api/' . $tenantID . '/cmi/okfail';
            $urlCALLBACK = 'https://' . $appUrl . '/api/cmi/callback';
            $okUrl = $urlOKFAIL;
            $failUrl = $urlOKFAIL;
            $callbackUrl = $urlCALLBACK;
            $rnd = microtime();
            $params->clientid = env('CMI_CLIENT_ID');
            $params->gatewayurl = env('CMI_BASE_URL');
            $params->amount = $invoice->total;
            $params->okUrl = $okUrl;
            $params->failUrl = $failUrl;
            $params->TranType = 'PreAuth';
            $params->callbackUrl = $callbackUrl;
            $params->shopurl = "";
            $params->currency = "504";
            $params->rnd = $rnd;
            $params->storetype = '3D_PAY_HOSTING';
            $params->hashAlgorithm = 'ver3';
            $params->lang = 'fr';
            $params->refreshtime = '5';
            $params->BillToName = $doctor->first_name . ' ' . $doctor->last_name;
            $params->BillToCompany = $cabinet->name;
            $params->BillToStreet1 = $cabinet->address;
            $params->BillToCity = optional($cabinet->city)->name;
            $params->BillToStateProv = "";
            $params->BillToPostalCode = "";
            $params->BillToCountry = optional($cabinet->city)->country->name ?? null;
            $params->email = $cabinet->email;
            $params->tel = $cabinet->landline;
            $params->encoding = 'UTF-8';
            $params->oid = $invoice->reference;

            $data = $params->toArray();
            $hash = hashValue($data);
            $data['HASH'] = $hash;
            $data = unsetData($data);

            $cmiResponse = CmiResponse::firstWhere('oid', $invoice->reference);
            if (!$cmiResponse) {
                $newCmiResponse = new CmiResponse();
                $newCmiResponse->oid = $invoice->reference;
                $newCmiResponse->cabinet_id = $cabinet->id;
                $newCmiResponse->amount = $invoice->total;
                $newCmiResponse->save();
            }

            $data = [
                'data' => $data,
                'invoice' => $this->toArray($invoice),
                'url' => $params->gatewayurl,
                'cabinet' => $cabinet->toArray(),
                'total' => number_format($invoice->total, 2, ',', ' '),

            ];
            return ResponseBuilder::asSuccess()->withData($data)->build();
        } else {
            // Assign Offer and packs to the cabinet
            // update invoice as paid
            // return invoice reference
            $this->assignOfferOrAndPacksToCabinet($invoice);
            foreach ($mail_data as $mail) {
                $details = [
                    'pack_name' => $mail['pack_name'] ?? null,
                    'cabinet_name' => $cabinet->name ?? null,
                    'pack_price' => $mail['pack_price'] ?? null,
                    'coupon_name' => $coupon->code ?? null,
                ];
                PackPurchaseMailJob::dispatch($details);
            }
            $subscription_details = [
                'subscription_name' => $subscription_mail_data['subscription_name'] ?? null,
                'cabinet_name' => $cabinet->name ?? null,
                'subscription_price' => $subscription_mail_data['subscription_price'] ?? null,
                'coupon_name' => $coupon->code ?? null,
            ];
            SubscriptionPurchaseMailJob::dispatch($subscription_details);
            return ResponseBuilder::asSuccess()->withData($this->toArray($invoice))->build();
        }
    }

    /*
     * Store Invoice and send CMI pay data.
     */

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Invoice $invoice)
    {
        $cabinet = $invoice->cabinet;
        $doctor = Auth::user();
        $invoiceLines = $invoice->invoiceLines;
        $offers = [];
        $packs = [];
        foreach ($invoiceLines as $invoiceLine) {
            if ($invoiceLine->category == 'offer') {
                $offer = Offer::find($invoiceLine->product_id);
                if ($offer) {
                    $offers[] = [
                        'id' => $invoiceLine->id,
                        'cabinet_id' => $invoiceLine->cabinet_id,
                        'price' => $invoiceLine->price,
                        'duration' => $invoiceLine->duration,
                        'description' => $invoiceLine->description,
                        'offer' => [
                            'id' => $offer->id,
                            'name' => $offer->name,
                            'price' => $invoiceLine->price,
                            'nbr_patients' => $offer->nbr_patients,
                            'nbr_minutes_teleconsultation' => $offer->nbr_minutes_teleconsultation,
                            'nbr_users' => $offer->nbr_users,
                            'nbr_sms' => $offer->nbr_sms,
                            'duration' => $invoiceLine->duration,
                            'storage_size' => $offer->storage_size,
                            'customized' => $offer->customized,
                            'active' => $offer->active
                        ]
                    ];
                }
            }
            if ($invoiceLine->category == 'pack') {
                $pack = Pack::find($invoiceLine->product_id);
                if ($pack) {
                    $packs[] = [
                        'id' => $invoiceLine->id,
                        'cabinet_id' => $invoiceLine->cabinet_id,
                        'price' => $invoiceLine->price,
                        'description' => $invoiceLine->description,
                        'pack' => [
                            'id' => $pack->id,
                            'name' => $pack->name,
                            'unit' => $pack->unit,
                            'pack_limit' => $pack->pack_limit,
                            'price' => $pack->price,
                            'active' => $pack->active,
                            'pack_object_id' => $pack->pack_object_id,
                            'pack_object' => $pack->packObject->name
                        ]
                    ];
                }
            }
        }
        $createdAt = new DateTime($invoice->created_at);
        return [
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
            'reference' => $invoice->reference,
            'date' => $createdAt->getTimestamp(),
            'data' => [
                'BillToCity' => optional($cabinet->city)->name,
                'BillToCompany' => $cabinet->name,
                'BillToCountry' => optional($cabinet->city)->country->name ?? null,
                'BillToName' => $doctor->first_name . ' ' . $doctor->last_name,
                'BillToStreet1' => $cabinet->address,
            ],
        ];
    }

    public function assignOfferOrAndPacksToCabinet($invoice)
    {
        $invoice->status = 'paid';
        $current_timestamp = Carbon::now()->timestamp;

        if ($invoice->save()) {
            foreach ($invoice->invoiceLines as $invoiceLine) {

                $subscription = Subscription::firstWhere([
                    ['isActive', 1],
                    ['cabinet_id', $invoice->cabinet_id]
                ]);
                switch ($invoiceLine->category) {
                    case 'offer':
                        if ($subscription) {
                            $exceeded_minutes = $this->calculateExceededMinutesInTeleconsultation($subscription);
                            if ($subscription->offer_id == $invoiceLine->product_id) {
                                $end_date = Carbon::createFromTimestamp(max($current_timestamp,
                                    $subscription->end_date))->addMonths($invoiceLine->duration)->subDay();
                                $subscription->end_date = $end_date->timestamp;
                                if ($exceeded_minutes > 0) {
                                    $subscription->nbr_minutes_teleconsultation = $exceeded_minutes;
                                    $invoiceLine->description =
                                        "minutes_deducted__" . $exceeded_minutes;
                                    $invoiceLine->save();
                                } else {
                                    $subscription->nbr_minutes_teleconsultation = 0;
                                }
                                $subscription->save();
                            } else {
                                $end_date = Carbon::now()->addMonths($invoiceLine->duration)->subDay();

                                $offer = Offer::firstWhere('id', $invoiceLine->product_id);

                                Subscription::where('cabinet_id', $invoice->cabinet_id)->update(['isActive' => 0]);
                                tenantCacheFlush('me');
                                $new_subscription = new Subscription([
                                    "offer_id" => $invoiceLine->product_id,
                                    "cabinet_id" => $invoice->cabinet_id,
                                    "start_date" => $current_timestamp,
                                    "end_date" => $end_date->timestamp,
                                    "price" => $invoiceLine->price,
                                    "nbr_patients" => $subscription->nbr_patients,
                                    "nbr_users" => $subscription->nbr_users,
                                    "nbr_sms" => 0,
                                    "storage_size" => $subscription->storage_size,
                                    "isActive" => 1,
                                ]);
                                if ($exceeded_minutes > 0) {
                                    $new_subscription->nbr_minutes_teleconsultation = $exceeded_minutes;
                                    $invoiceLine->description =
                                        "minutes_deducted__" . $exceeded_minutes;
                                    $invoiceLine->save();
                                } else {
                                    $new_subscription->nbr_minutes_teleconsultation = 0;
                                }
                                $new_subscription->save();
                            }
                        } else {
                            $offer = Offer::firstWhere('id', $invoiceLine->product_id);
                            $end_date = Carbon::now()->addMonths($invoiceLine->duration)->subDay();
                            $new_subscription = new Subscription([
                                "offer_id" => $invoiceLine->product_id,
                                "cabinet_id" => $invoice->cabinet_id,
                                "start_date" => $current_timestamp,
                                "end_date" => $end_date->timestamp,
                                "price" => $invoiceLine->price,
                                "nbr_patients" => 0,
                                "nbr_users" => 0,
                                "nbr_sms" => 0,
                                "storage_size" => 0,
                                "nbr_minutes_teleconsultation" => 0,
                                "isActive" => 1,
                            ]);
                            $new_subscription->save();
                        }
                        break;

                    case 'pack':


                        $pack = Pack::find($invoiceLine->product_id);
                        if ($pack->packObject->object == 'TELECONSULTATION') {
                            $subscriptionPack = new SubscriptionPack([
                                "cabinet_id" => $invoice->cabinet_id,
                                "subscription_id" => $subscription->id,
                                "pack_id" => $pack->id,
                                "unit" => $pack->unit,
                                "price" => $invoiceLine->price,
                                "isActive" => 1,
                            ]);
                            $exceeded_minutes = $this->calculateExceededMinutesInTeleconsultation($subscription);

                            if ($exceeded_minutes > 0) {
                                $subscriptionPack->pack_limit = $exceeded_minutes;
                                $subscription->nbr_minutes_teleconsultation = $subscription->nbr_minutes_teleconsultation - $exceeded_minutes;
                                $subscription->save();

                                $invoiceLine->description = "minutes_deducted__" . $exceeded_minutes;
                                $invoiceLine->save();
                            } else {
                                $subscriptionPack->pack_limit = 0;
                            }

                            $subscriptionPack->save();
                        } elseif ($pack->packObject->object != 'USER') {
                            $subscriptionPack = new SubscriptionPack([
                                "cabinet_id" => $invoice->cabinet_id,
                                "subscription_id" => $subscription->id,
                                "pack_id" => $pack->id,
                                "unit" => $pack->unit,
                                "price" => $invoiceLine->price,
                                "isActive" => 1,
                            ]);
                            $subscriptionPack->save();
                        } else {
                            $end_date = Carbon::now()->addMonths($invoiceLine->duration)->subDay();

                            $subscriptionPack = new SubscriptionPack([
                                "cabinet_id" => $invoice->cabinet_id,
                                "subscription_id" => $subscription->id,
                                "pack_id" => $pack->id,
                                "unit" => $pack->unit,
                                "start_date" => $current_timestamp,
                                "end_date" => $end_date->timestamp,
                                "price" => $invoiceLine->price,
                                "isActive" => 1,
                            ]);
                            $subscriptionPack->save();
                        }
                        break;
                }
            }
        }
    }


    public function calculateExceededMinutesInTeleconsultation($subscription)
    {
        $consumption = $subscription->nbr_minutes_teleconsultation;
        $offer = Offer::find($subscription->offer_id);
        $offer_limit = $offer->nbr_minutes_teleconsultation;
        $pack_limit = 0;
        $subscriptionPacks = SubscriptionPack::where([
            ['isActive', 1],
            ['cabinet_id', $subscription->cabinet_id],
        ])->get();
        foreach ($subscriptionPacks as $subscriptionPack) {
            if ($subscriptionPack->pack->packObject->object == 'TELECONSULTATION') {
                $consumption = $consumption + $subscriptionPack->pack_limit;
                $pack_limit = $pack_limit + $subscriptionPack->pack->pack_limit;
            }
        }

        return $consumption - ($offer_limit + $pack_limit);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/offers/invoices",
     *   tags={"Offers"},
     *   summary="Get all invoices",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function invoices(Request $request)
    {

        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $invoices = Invoice::where(['cabinet_id' => $cabinet->id, 'status' => 'paid'])->orderBy($order_by, $order);
        if ($request->has('keyword')) {
            $invoices = $invoices->where(
                DB::raw("CONCAT(reference, ' ', status)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }
        $listInvoices = $invoices->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        foreach ($listInvoices as $key => $invoice) {
            $listInvoices[$key] = $this->toArray($invoice);
        }

        $data = array_merge($listInvoices->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/offers/subscriptions",
     *   tags={"Offers"},
     *   summary="Get current subscription",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function currentSubscriptions(Request $request)
    {

        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id]
        ]);

        $current_timestamp = Carbon::now()->timestamp;

        if ($subscription) {
            if ($subscription->start_date < $current_timestamp && $subscription->end_date > $current_timestamp) {

                return ResponseBuilder::success($this->subscriptiontoArray($subscription));
            }
        }

        return ResponseBuilder::asSuccess()->withMessage('You don\'t have an active subscription')->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function subscriptiontoArray(Subscription $subscription)
    {

        $offer = Offer::firstWhere('id', $subscription->offer_id);

        return [

            'current_offer' => $this->offerToArray($offer),
            'subscrption_details' => [
                'id' => $subscription->id,
                'offer_id' => $subscription->offer_id,
                'cabinet_id' => $subscription->cabinet_id,
                'start_date' => $subscription->start_date,
                'end_date' => $subscription->end_date,
                'price' => $subscription->price,
                'nbr_patients' => $subscription->nbr_patients,
                'nbr_minutes_teleconsultation' => $subscription->nbr_minutes_teleconsultation,
                'nbr_users' => $subscription->nbr_users,
                'nbr_sms' => $subscription->nbr_sms,
                'storage_size' => $subscription->storage_size,
                'isActive' => $subscription->isActive
            ]
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/offers/consumptions",
     *   tags={"Offers"},
     *   summary="Get consumptions of current offer and packs",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function consumptionOfferPacks(Request $request)
    {

        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);


        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id]
        ]);

        $current_timestamp = Carbon::now()->timestamp;

        $data = [];
        if ($subscription) {
            if ($subscription->start_date < $current_timestamp && $subscription->end_date > $current_timestamp) {

                $data['consumption_offer'] = [
                    'id' => $subscription->id,
                    'offer_id' => $subscription->offer_id,
                    'cabinet_id' => $subscription->cabinet_id,
                    'start_date' => $subscription->start_date,
                    'end_date' => $subscription->end_date,
                    'price' => $subscription->price,
                    'counter_patients' => $subscription->nbr_patients,
                    'counter_minutes_teleconsultation' => $subscription->nbr_minutes_teleconsultation,
                    'counter_users' => $subscription->nbr_users,
                    'counter_sms' => $subscription->nbr_sms,
                    'counter_storage_size' => $subscription->storage_size,
                    'isActive' => $subscription->isActive
                ];
            }
        }

        $subscriptionPacks = $subscriptionPacks = SubscriptionPack::where([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id]
        ])->get();

        if ($subscriptionPacks) {

            $dataSubscriptionPacks = [];
            foreach ($subscriptionPacks as $subscriptionPack) {
                if ($subscriptionPack->start_date != null || $subscriptionPack->start_date != 0 && $subscriptionPack->start_date < $current_timestamp && $subscriptionPack->end_date > $current_timestamp) {
                    $pack = Pack::find($subscriptionPack->pack_id);
                    $dataSubscriptionPacks[] = [
                        'pack_object' => $pack->packObject->name,
                        'pack_limit' => $pack->pack_limit,
                        'consumption' => $subscriptionPack->pack_limit,
                        'start_date' => $subscriptionPack->start_date,
                        'end_date' => $subscriptionPack->end_date,
                    ];
                } else {
                    $pack = Pack::find($subscriptionPack->pack_id);
                    if ($pack->pack_limit > $subscriptionPack->pack_limit) {
                        $dataSubscriptionPacks[] = [
                            'pack_object' => $pack->packObject->name,
                            'pack_limit' => $pack->pack_limit,
                            'consumption' => $subscriptionPack->pack_limit,
                        ];
                    }
                }
            }


            $data['consumption_pack'] = $dataSubscriptionPacks;
        }

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/offers/subcriptionpacks",
     *   tags={"Offers"},
     *   summary="Get current subscription packs",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function currentSubscriptionsPacks(Request $request)
    {

        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        $current_timestamp = Carbon::now()->timestamp;

        $subscriptionPacks = SubscriptionPack::where([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            /*['start_date','<',$current_timestamp],
            ['end_date','>',$current_timestamp],*/
        ])->get();


        if ($subscriptionPacks) {

            $data = [];
            foreach ($subscriptionPacks as $subscriptionPack) {
                if ($subscriptionPack->start_date != null || $subscriptionPack->start_date != 0 && $subscriptionPack->start_date < $current_timestamp && $subscriptionPack->end_date > $current_timestamp) {
                    $data[] = $this->subscriptionPackToArray($subscriptionPack);
                } else {
                    $pack = Pack::find($subscriptionPack->pack_id);
                    if ($pack->pack_limit > $subscriptionPack->pack_limit) {
                        $data[] = $this->subscriptionPackToArray($subscriptionPack);
                    }
                }
            }
            return ResponseBuilder::success($data);
        }

        return ResponseBuilder::asSuccess()->withMessage('You don\'t have an active subscription packs')->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function subscriptionPackToArray(SubscriptionPack $subscriptionPack)
    {
        $pack = Pack::find($subscriptionPack->pack_id);
        return [
            'current_offer' => $this->packToArray($pack),
            'subscrption_details' => [
                'id' => $subscriptionPack->id,
                'cabinet_id' => $subscriptionPack->cabinet_id,
                'subscription_id' => $subscriptionPack->subscription_id,
                'pack_id' => $subscriptionPack->pack_id,
                'start_date' => $subscriptionPack->start_date,
                'end_date' => $subscriptionPack->end_date,
                'unit' => $subscriptionPack->unit,
                'pack_limit' => $subscriptionPack->pack_limit,
                'price' => $subscriptionPack->price,
                'isActive' => $subscriptionPack->isActive
            ]
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/consumptions/teleconsultation",
     *   tags={"Offers"},
     *   summary="Get current consumption of teleconsultation",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getConsumptionTeleconsultation(Request $request)
    {

        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ]);

        $consumption = $subscription->nbr_minutes_teleconsultation;
        $offer = Offer::find($subscription->offer_id);
        $offer_limit = $offer->nbr_minutes_teleconsultation;

        $pack_limit = 0;
        $subscriptionPacks = SubscriptionPack::where([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
        ])->get();
        foreach ($subscriptionPacks as $subscriptionPack) {
            if ($subscriptionPack->pack->packObject->object == 'TELECONSULTATION') {
                $consumption = $consumption + $subscriptionPack->pack_limit;
                $pack_limit = $pack_limit + $subscriptionPack->pack->pack_limit;
            }
        }

        $data = [
            'pack_limit_teleconsultation' => $offer_limit + $pack_limit,
            'consumption_teleconsultation' => $consumption,
        ];

        return ResponseBuilder::success($data);
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/consumptions/teleconsultation",
     *   tags={"Offers"},
     *   summary="Get current consumption of teleconsultation",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function updateConsumptionTeleconsultation(Request $request)
    {

        $this->consumption_teleconsultation = $request->consumption_teleconsultation;
        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ]);

        $consumption = $subscription->nbr_minutes_teleconsultation;


        $offer = Offer::find($subscription->offer_id);
        $offer_limit = $offer->nbr_minutes_teleconsultation;

        if ($consumption < $offer_limit) {
            $subscription->nbr_minutes_teleconsultation = $subscription->nbr_minutes_teleconsultation + $this->consumption_teleconsultation;
            $subscription->save();
        } else {
            $subscriptionPacks = SubscriptionPack::where([
                ['isActive', 1],
                ['cabinet_id', $cabinet->id],
            ])->get();
            if (count($subscriptionPacks) > 0) {
                foreach ($subscriptionPacks as $subscriptionPack) {
                    if ($subscriptionPack->pack->packObject->object == 'TELECONSULTATION') {
                        if (($subscriptionPack->pack_limit + $this->consumption_teleconsultation) <= $subscriptionPack->pack->pack_limit) {
                            $subscriptionPack->pack_limit = $subscriptionPack->pack_limit + $this->consumption_teleconsultation;
                            if ($subscriptionPack->pack_limit == $subscriptionPack->pack->pack_limit) {
                                $subscriptionPack->isActive = false;
                            }
                            $subscriptionPack->save();
                        }
                    }
                }
            } else {
                $subscription->nbr_minutes_teleconsultation = $subscription->nbr_minutes_teleconsultation + $this->consumption_teleconsultation;
                $subscription->save();
            }
        }

        return ResponseBuilder::success();
    }

    /**
     * @OA\Schema(
     *     schema="ValidateCouponRequest",
     *     type="object",
     *     title="Validate Coupon  Request",
     *     required={"code","total"},
     *     properties={
     *         @OA\Property(property="code", type="string"),
     *         @OA\Property(property="total", type="number" ,format="float"),
     *     }
     * )
     * @OA\Post(
     *   path="/api/tenant/coupon/validate",
     *   tags={"Offers"},
     *   summary="Check validate coupon",
     *    @OA\RequestBody(
     *         required=true,
     *         description="Validate Coupon object",
     *         @OA\JsonContent(ref="#/components/schemas/ValidateCouponRequest")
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
    public function validateCoupon(Request $request)
    {
        $rules = [
            'total' => 'required|numeric|min:0',
            'code' => 'required',
        ];


        $total = 0;
        $discount = 0;
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $current_timestamp = Carbon::now()->timestamp;

        $coupon = Coupon::firstWhere([
            ['code', $request->code],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ]);

        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        if ($coupon) {
            $coupon_used = Invoice::firstWhere([
                ['coupon_id', $coupon->id],
                ['cabinet_id', $cabinet->id],
                ['status', 'paid'],
            ]);
            if ($coupon_used) {
                return ResponseBuilder::asError(400)->withMessage('coupon_already_used')->build();
            }

            if ($coupon->limit > $coupon->counter) {
                if ($coupon->type == 'amount') {
                    $total = $request->total - $coupon->value;
                    $discount = $coupon->value;
                } else {
                    $total = $request->total - ($request->total * $coupon->value / 100);
                    $discount = $request->total * $coupon->value / 100;
                }
            }

            $data = [
                'total' => $total,
                'discount' => $discount,
            ];
            return ResponseBuilder::asSuccess()->withMessage('valid_coupon')->withData($data)->build();
        } else {

            $data = [
                'total' => $request->total,
                'discount' => $discount,
            ];
            return ResponseBuilder::asError(422)->withMessage('invalid_coupon')->withData($data)->build();
        }
    }

    /**
     * @OA\Schema(
     *     schema="PacksArrayRequest",
     *     type="object",
     *     title="packs array Request",
     *     required={"id"},
     *     properties={
     *         @OA\Property(property="duration", type="integer"),
     *         @OA\Property(property="id", type="integer"),
     *     }
     * )
     * @OA\Schema(
     *     schema="OffersArrayRequest",
     *     type="object",
     *     title="Offers array Request",
     *     required={"id","duration"},
     *     properties={
     *         @OA\Property(property="duration", type="integer"),
     *         @OA\Property(property="id", type="integer"),
     *     }
     * )
     * @OA\Schema(
     *     schema="CalculateInvoiceTotalRequest",
     *     type="object",
     *     title="Calculate invoice total Request",
     *     properties={
     *         @OA\Property(property="packs", type="array",
     *              @OA\Items(ref="#/components/schemas/PacksArrayRequest"),
     *          description="array of packs ",
     *          example="[{'duration' :1, 'id':1}]"
     *          ),
     *         @OA\Property(property="offers", type="array",
     *              @OA\Items(ref="#/components/schemas/OffersArrayRequest"),
     *          description="array of offers ",
     *          example="[{'duration' :1, 'id':1}]"
     *          ),
     *     }
     * )
     * @OA\Post (
     *   path="/api/tenant/invoices/calculate",
     *   tags={"Offers"},
     *   summary="Calculate final invoice",
     *    @OA\RequestBody(
     *         required=true,
     *         description="Calculate Invoice total request",
     *         @OA\JsonContent(ref="#/components/schemas/CalculateInvoiceTotalRequest")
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
    public function calculateInvoiceTotal(Request $request)
    {
        $total = 0;
        if ($request->has('offers')) {
            $offers = $request->offers;

            foreach ($offers as $offer) {
                $offerModel = Offer::find($offer['id']);
                $offerPrice = OfferPrice::firstWhere([
                    ['offer_id', $offerModel->id],
                    ['duration', $offer['duration']],
                ]);
                $total = $total + ($offerPrice->price * $offer['duration']);
            }
        }

        if ($request->has('packs')) {
            $pasks = $request->packs;
            foreach ($pasks as $p) {
                $pack = Pack::find($p['id']);
                if ($pack) {
                    $total = $total + $pack->price;
                }
                // $total = $total + $pack->price;
            }
        }


        $data = [
            'total' => $total,
        ];

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
}
