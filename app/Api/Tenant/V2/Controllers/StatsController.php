<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Appointment;
use App\Bill;
use App\Consultation;
use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\Citation;
use App\Models\Central\DashboardImage;
use App\Models\Central\Offer;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Patient;
use App\User;
use Auth;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class StatsController extends Controller
{
    /**
     * @var array
     */
    private $monthsOfYear;
    /**
     * @var array
     */
    private $daysOfWeek;

    /**
     * @var array
     */
    private $jours;

    /**
     * @var array
     */
    private $mois;

    /**
     * Create a new StatsController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:repositories-list|repositories-create|repositories-edit|repositories-delete',
            ['only' => ['index', 'store']]);
        $this->middleware('permission:repositories-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:repositories-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:repositories-delete', ['only' => ['destroy']]);

        $this->jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
        $this->daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        $this->monthsOfYear = [
            'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October',
            'November', 'December'
        ];
        $this->mois = [
            'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre',
            'Décembre'
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/stats/{filter?}",
     *   summary="Get Stats about different sections (only consultations & patients at the moment)",
     *   tags={"STATS"},
     *   @OA\Parameter(
     *         name="filter",
     *         in="path",
     *         required=false,
     *         description="whether to get stats for today, this week, last week, last month or last year"
     *     ),
     *     @OA\Parameter(
     *         name="section",
     *         in="query",
     *         required=false,
     *         description="which section to get stats for, default is appointements (available: appointements, patients, consultations, bills"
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
    public function getStats(Request $request, $filter = 'today')
    {
        if (!in_array($filter, ["week", "lastWeek", "lastMonth", "lastYear", "year", "month", "week"])) {
            return ResponseBuilder::asError(401)->withMessage('The /stats/{filter} values should be one of the following: week, lastWeek, lastMonth, lastYear')->build();
        }

        $stats = [];
        $section = $request->get('section', 'all');
//        if (in_array($section, ['appointements', 'all'])) {
//            $stats['appointements'] = $this->filterQuery(Appointment::where('status', 'finished'), $filter)->map(function($item) {
//                return $item->count();
//            });
//        }
//        if (in_array($section, ['bills', 'all'])) {
//            $stats['bills'] = $this->filterQuery(Bill::where('status', 'paid'), $filter)->map(function($item) {
//                return $item->count();
//            });
//        }
        if (in_array($section, ['patients', 'all'])) {
            $stats['patients'] = $this->filterQuery(Patient::query(), $filter)->map(function ($item) {
                return $item->count();
            });
        }
        if (in_array($section, ['consultations', 'all'])) {
            $stats['consultations'] = $this->filterQuery(Consultation::where('status', 'finished'),
                $filter)->map(function ($item) {
                return $item->count();
            });
        }

        $stats = $this->frontFriendlyStats($stats, $filter);

        return ResponseBuilder::success($stats);
    }

    private function filterQuery($query, $filter, $beforeFilter = false)
    {
        $now = Carbon::now();

        switch ($filter) {
            case 'week':
                $query = $query->whereDate('created_at', '>=',
                    ($beforeFilter ? $now->copy()->subWeek()->startOfWeek() : $now->copy()->startOfWeek()))
                    ->whereDate('created_at', '<=', $now->copy()->endOfWeek())
                    ->get()->groupBy(function ($item) {
                        return Carbon::parse($item->created_at)->format('l');
                    });
                break;
            case 'lastWeek':
                $now = $now->copy()->subWeek();
                $query = $query->whereDate('created_at', '>=',
                    ($beforeFilter ? $now->copy()->subWeek()->startOfWeek() : $now->copy()->startOfWeek()))
                    ->whereDate('created_at', '<=', $now->copy()->endOfWeek())
                    ->get()->groupBy(function ($item) {
                        return Carbon::parse($item->created_at)->format('l');
                    });
                break;
            case 'month':
                $query = $query->whereDate('created_at', '>=',
                    ($beforeFilter ? $now->copy()->subMonth()->startOfMonth() : $now->copy()->startOfMonth()))
                    ->whereDate('created_at', '<=', $now->copy()->endOfMonth())
                    ->get()->groupBy(function ($item) {
                        return Carbon::parse($item->created_at)->format('d');
                    });
                break;
            case 'lastMonth':
                $now = $now->copy()->subMonth();
                $query = $query->whereDate('created_at', '>=',
                    ($beforeFilter ? $now->copy()->subMonth()->startOfMonth() : $now->copy()->startOfMonth()))
                    ->whereDate('created_at', '<=', $now->copy()->endOfMonth())
                    ->get()->groupBy(function ($item) {
                        return Carbon::parse($item->created_at)->format('d');
                    });
                break;
            case 'year':
                $query = $query->whereDate('created_at', '>=',
                    ($beforeFilter ? $now->copy()->subYear()->startOfYear() : $now->copy()->startOfYear()))
                    ->whereDate('created_at', '<=', $now->copy()->endOfYear())
                    ->get()->groupBy(function ($item) {
                        return Carbon::parse($item->created_at)->format('F');
                    });
                break;
            case 'lastYear':
                $now = $now->copy()->subYear();
                $query = $query->whereDate('created_at', '>=',
                    ($beforeFilter ? $now->copy()->subYear()->startOfYear() : $now->copy()->startOfYear()))
                    ->whereDate('created_at', '<=', $now->copy()->endOfYear())
                    ->get()->groupBy(function ($item) {
                        return Carbon::parse($item->created_at)->format('F');
                    });
                break;
            default:
                $query = $query->whereDate('created_at',
                    ($beforeFilter ? $now->copy()->subDay()->format('Y-m-d') : $now->copy()->format('Y-m-d')))
                    ->get()->groupBy(function ($item) {
                        return Carbon::parse($item->created_at)->format('H');
                    });
                break;
        }

        return $query;
    }

    private function frontFriendlyStats($stats, $filter)
    {
        $formattedStats = [];
        switch ($filter) {
            case 'week';
            case 'lastWeek':
                foreach ($this->daysOfWeek as $day) {
                    $i = array_search($day, $this->daysOfWeek);
                    $formattedStats[] = [
                        'name' => $this->daysOfWeek[$i],
                        'consulting' => $stats['consultations']->get($day, 0),
                        'newPatients' => $stats['patients']->get($day, 0)
                    ];
                }
                break;

            case 'month';
            case 'lastMonth':
                for ($i = 1; $i <= Carbon::now()->endOfMonth()->format('d'); $i++) {
                    $formattedStats[] = [
                        'name' => $i,
                        'consulting' => $stats['consultations']->get(sprintf('%02d', $i), 0),
                        'newPatients' => $stats['patients']->get(sprintf('%02d', $i), 0)
                    ];
                }
                break;

            case 'year';
            case 'lastYear':
                foreach ($this->monthsOfYear as $month) {
                    $i = array_search($month, $this->monthsOfYear);
                    $formattedStats[] = [
                        'name' => $this->monthsOfYear[$i],
                        'consulting' => $stats['consultations']->get($month, 0),
                        'newPatients' => $stats['patients']->get($month, 0)
                    ];
                }
                break;
            default:
                break;
        }
        return $formattedStats;
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/stats/report/{filter?}",
     *   summary="Get a report about different sections",
     *   tags={"STATS"},
     *   @OA\Parameter(
     *         name="filter",
     *         in="path",
     *         required=false,
     *         description="whether to get stats for today, this week, last week, last month or last year"
     *     ),
     *     @OA\Parameter(
     *         name="section",
     *         in="query",
     *         required=false,
     *         description="which section to get stats for, default is appointements (available: appointements, patients, consultations, bills"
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
    public function getReport(Request $request, $filter = 'today')
    {
        if (!in_array($filter, ["today", "lastWeek", "lastMonth", "lastYear", "year", "month", "week"])) {
            return ResponseBuilder::asError(401)->withMessage('The /stats/{filter} values should be one of the following: today, lastWeek, lastMonth, lastYear')->build();
        }

        $stats = [];
        $section = $request->get('section', 'all');
        if ($section == 'appointements' || $section == 'all') {
            $apts = [
                'current' => $this->filterQuery(Appointment::where('status', 'finished'), $filter)->map(function ($item
                ) {
                    return $item->count();
                }),
                'before' => Appointment::where('status', 'finished')->get()->count()
            ];
            $stats['appointements'] = [
                'count' => array_sum($apts['current']->values()->toArray()),
                'percentage' => $this->calculateDiffPercentage($apts['current'], $apts['before'])
            ];
        }
        if ($section == 'bills' || $section == 'all') {
            $bills = [
                'current' => $this->filterQuery(Bill::where('status', 'paid')->where('isArchived',
                    false)->where('draft_mode', false), $filter)->map(function ($item) {
                    return $item->count();
                }),
                'before' => Bill::where('status', 'paid')->where('isArchived', false)->where('draft_mode',
                    false)->get()->count()
            ];
            $stats['bills'] = [
                'count' => array_sum($bills['current']->values()->toArray()),
                'percentage' => $this->calculateDiffPercentage($bills['current'], $bills['before'])
            ];
        }
        if ($section == 'patients' || $section == 'all') {
            $patients = [
                'current' => $this->filterQuery(Patient::where('archived', false), $filter)->map(function ($item) {
                    return $item->count();
                }),
                'before' => Patient::where('archived', false)->get()->count()
            ];
            $stats['patients'] = [
                'count' => array_sum($patients['current']->values()->toArray()),
                'percentage' => $this->calculateDiffPercentage($patients['current'], $patients['before'])
            ];
        }
        if ($section == 'consultations' || $section == 'all') {
            $consultations = [
                'current' => $this->filterQuery(Consultation::where('status', 'finished')->where('isControl', 0),
                    $filter)->map(function ($item) {
                    return $item->count();
                }),
                'before' => Consultation::where('status', 'finished')->where('isControl', 0)->get()->count()
            ];
            $stats['consultations'] = [
                'count' => array_sum($consultations['current']->values()->toArray()),
                'percentage' => $this->calculateDiffPercentage($consultations['current'], $consultations['before'])
            ];
        }

        return ResponseBuilder::success($stats);
    }

    private function calculateDiffPercentage(Collection $current, int $before)
    {
        $percentage = 0;
        $currentSum = array_sum($current->values()->toArray());
        $beforeSum = $before;
        if ($currentSum != 0 & $beforeSum != 0) {
            //$percentage = ($beforeSum / $currentSum - 1) * 100;
            $percentage = ($currentSum * 100) / $beforeSum;
        } elseif ($currentSum != 0 & $beforeSum == 0) {
            $percentage = 100;
            //$percentage = ($currentSum <=> $beforeSum) * 100;
        }
        return $percentage;
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/stats/bills",
     *   summary="count all paid and unpaid bills",
     *   tags={"STATS"},
     *   @OA\Parameter(
     *       name="start_date",
     *       in="path",
     *       required=true,
     *       description="start_date"
     *   ),
     *   @OA\Parameter(
     *       name="end_date",
     *       in="path",
     *       required=true,
     *       description="end_date"
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     */
    public function getBills(Request $request)
    {
        $rules = [
            'doctor_id' => 'required',
            'start_date' => 'required|numeric',
            'end_date' => 'required|numeric',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $connected_user = auth()->user();

        $doctor_id = $request->doctor_id;
        $request_start_date = $request->start_date;
        $request_end_date = $request->end_date;

        $draft = $request->get('draft', 0);
        $start_date = Carbon::createFromTimestamp($request_start_date);
        $end_date = Carbon::createFromTimestamp($request_end_date);

        $bills = Bill::join('consultations', 'consultations.id', 'bills.consultation_id')
            ->join('patients', 'patients.id', 'consultations.patient_id')
            ->join('appointments', 'appointments.id', 'consultations.appointment_id')
            ->join('appointment_types', 'appointment_types.id', 'appointments.type_id');
        $bills = $bills
            ->where('bills.isArchived', false)
            ->where('bills.draft_mode', $draft)
            ->where('bills.status', '!=', 'canceled');

        if ($doctor_id === 'all') {
            // $active_doctors = User::where('active', true)->get()->pluck('id');
            $parents_ids = $connected_user->parents->where('active', true)->pluck('id')->toArray();
            $children_ids = $connected_user->childs->where('active', true)->pluck('id')->toArray();
            $doctor_ids = array_merge($parents_ids, $children_ids);
            $doctor_ids[] = $connected_user->id;
            $bills = $bills->whereIn('consultations.doctor_id', $doctor_ids);
        } else {
            $bills = $bills->where('consultations.doctor_id', $doctor_id);
        }

        if ($request->filled('start_date')) {
            $bills = $bills->whereDate('bills.created_at', '>=', $start_date->toDateString());
        }
        if ($request->filled('end_date')) {
            $bills = $bills->whereDate('bills.created_at', '<=', $end_date->toDateString());
        }

        $bills_not_paid = clone $bills;
        $bills_not_paid = $bills_not_paid->where(function ($query) {
            $query->where('bills.status', 'pending')
                ->orWhere('bills.status', 'partial_payment');
        });
        $all_bills = clone $bills;

        $totalBillsNotPaid = 0;
        $totalBills = 0;
        $bills_not_paid = $bills_not_paid->get("bills.*");
        $all_bills = $all_bills->get("bills.*");

        foreach ($bills_not_paid as $bill_not_paid) {
            if ($bill_not_paid->status === "pending") {
                $totalBillsNotPaid += $bill_not_paid->total;
            } elseif ($bill_not_paid->status === "partial_payment") {
                $totalBillsNotPaid += $bill_not_paid->total;
                $bills_partially_paid = app('App\Api\Tenant\V2\Controllers\DashboardController')->toArray($bill_not_paid)['bill_payments'];
                foreach ($bills_partially_paid as $bill_partially_paid) {
                    $totalBillsNotPaid -= $bill_partially_paid['total_paid'];
                }
            }
        }

        foreach ($all_bills as $bill) {
            $totalBills += $bill->total;
        }

        $data = array_merge(['total_bills_not_paid' => $totalBillsNotPaid], ['total_bills' => $totalBills]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/stats/subscription-details",
     *   tags={"STATS"},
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
    public function getSubDeatils(Request $request)
    {
        $now = Carbon::now()->endOfMonth();
        $users = User::where('active_to', '<=', $now)->orderBy('created_at', 'desc')->get();
        $usersData = [];
        foreach ($users as $user) {
            $userRole = $user->roles->all();
            $roles = [];

            foreach ($userRole as $role) {
                $roles[] = [
                    'id' => $role->id,
                    'name' => $role->name,
                ];
            }
            $active_to_timestamp = $user->active_to ? Carbon::createFromFormat('Y-m-d',
                $user->active_to)->timestamp : null;
            $access_to_timestamp = $user->access_to ? Carbon::createFromFormat('H:i:s',
                $user->access_to)->timestamp : null;
            $subData = [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'active_to_timestamp' => $active_to_timestamp,
                'access_to_timestamp' => $access_to_timestamp,
                'roles' => $roles,
            ];
            $usersData[] = $subData;
        }

        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id]
        ]);

        $current_timestamp = Carbon::now()->timestamp;

        if ($subscription) {
            if ($subscription->start_date < $current_timestamp && $subscription->end_date > $current_timestamp) {
                $data = array_merge(['subscriptions' => $this->subscriptiontoArray($subscription)],
                    ['expired_users' => $usersData]);
                return ResponseBuilder::success($data);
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
        $offer_prices = [];
        foreach ($offer->prices as $price) {
            $offer_prices[] = [
                'duration' => $price->duration,
                'price' => $price->price,
            ];
        }
        return [
            'sub_id' => $subscription->id,
            'end_date' => $subscription->end_date,
            'sub_price' => $subscription->price,
            'offer_id' => $offer->id,
            'offer_name' => $offer->name,
            'offer_prices' => $offer_prices,
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/stats/subs",
     *   summary="Get a report about different subscription stats",
     *   tags={"STATS"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getSubscriptionStats()
    {
        $now = Carbon::now();
        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        $subscription = Subscription::firstWhere(['cabinet_id' => $cabinet->id, 'isActive' => 1]);

        $data = [
            'nbr_patients' => [
                'count' => 0,
                'limit' => 0
            ],
            'nbr_minutes_teleconsultation' => [
                'count' => 0,
                'limit' => 0
            ],
            'nbr_users' => [
                'count' => 0,
                'limit' => 0
            ],
            'nbr_storage_size' => [
                'count' => 0,
                'limit' => 0
            ],
            'nbr_sms' => [
                'count' => 0,
                'limit' => 0
            ],
        ];

        if ($subscription) {
            $offer = $subscription->offer;
            if ($subscription->start_date < $now->timestamp && $subscription->end_date > $now->timestamp) {
                $data = [
                    'nbr_patients' => [
                        'count' => $subscription->nbr_patients,
                        'limit' => $offer->nbr_patients
                    ],
                    'nbr_minutes_teleconsultation' => [
                        'count' => is_null($subscription->nbr_minutes_teleconsultation) ? 0 : $subscription->nbr_minutes_teleconsultation,
                        'limit' => is_null($offer->nbr_minutes_teleconsultation) ? 0 : $offer->nbr_minutes_teleconsultation
                    ],
                    'nbr_users' => [
                        'count' => $subscription->nbr_users,
                        'limit' => $offer->nbr_users
                    ],
                    'nbr_storage_size' => [
                        'count' => round($subscription->storage_size / 1024 / 1024 / 1024, 3),
                        'limit' => $offer->storage_size
                    ],
                    'nbr_sms' => [
                        'count' => $subscription->nbr_sms,
                        'limit' => $offer->nbr_sms
                    ],
                ];
            }
        }


        $subscriptionPacks = SubscriptionPack::where(['isActive' => 1, 'cabinet_id' => $cabinet->id])->get();

        foreach ($subscriptionPacks as $subscriptionPack) {
            if ($subscriptionPack->pack->packObject->object == 'PATIENT') {
                $data['nbr_patients']['count'] += $subscriptionPack->pack_limit;
                $data['nbr_patients']['limit'] += $subscriptionPack->pack->pack_limit;
            } elseif ($subscriptionPack->pack->packObject->object == 'TELECONSULTATION') {
                $data['nbr_minutes_teleconsultation']['count'] += is_null($subscriptionPack->pack_limit) ? 0 : $subscriptionPack->pack_limit;
                $data['nbr_minutes_teleconsultation']['limit'] += $subscriptionPack->pack->pack_limit;
            } elseif ($subscriptionPack->pack->packObject->object == 'USER') {
                $data['nbr_users']['count'] += $subscriptionPack->pack_limit;
                $data['nbr_users']['limit'] += $subscriptionPack->pack->pack_limit;
            } elseif ($subscriptionPack->pack->packObject->object == 'STORAGE') {
                $data['nbr_storage_size']['count'] += $subscriptionPack->pack_limit;
                $data['nbr_storage_size']['limit'] += $subscriptionPack->pack->pack_limit;
            } elseif ($subscriptionPack->pack->packObject->object == 'SMS') {
                $data['nbr_sms']['count'] += $subscriptionPack->pack_limit;
                $data['nbr_sms']['limit'] += $subscriptionPack->pack->pack_limit;
            }
        }

        // $percentage_nbr_minutes_teleconsultation = count($data)>0 ? (100 - ($data['nbr_minutes_teleconsultation']['count']*100/($data['nbr_minutes_teleconsultation']['limit']==0 ? 1 : $data['nbr_minutes_teleconsultation']['limit'] ))) : 0;
        // $percentage_nbr_patients = count($data)>0 ? (100 - ($data['nbr_patients']['count']*100/($data['nbr_patients']['limit'] == 0 ? 1 : $data['nbr_patients']['limit']))):0;
        // $percentage_nbr_users = count($data)>0 ? (100 - ($data['nbr_users']['count']*100/($data['nbr_users']['limit'] == 0 ? 1 : $data['nbr_users']['limit'] ))):0;
        // $percentage_nbr_storage_size = count($data)>0 ? (100 - ($data['nbr_storage_size']['count']*100/($data['nbr_storage_size']['limit'] == 0 ? 1 : $data['nbr_storage_size']['limit'] ))):0;


        // $stats = [
        // 'min_consultation' => [
        // 'count' => count($data)>0 ? $data['nbr_minutes_teleconsultation']['count']:0,
        // 'percentage' => round($percentage_nbr_minutes_teleconsultation, 2)
        // ],
        // 'patients' => [
        // 'count' => count($data)>0 ? $data['nbr_patients']['count'] : 0,
        // 'percentage' => round($percentage_nbr_patients, 2)
        // ],
        // 'users' => [
        // 'count' => count($data)>0 ? $data['nbr_users']['count'] : 0,
        // 'percentage' => round($percentage_nbr_users, 2)
        // ],
        // 'storage' => [
        // 'count' => count($data)>0 ? $data['nbr_storage_size']['count'] : 0,
        // 'percentage' => round($percentage_nbr_storage_size, 2)
        // ],
        // ];

        $stats = [
            'min_consultation' => [
                'used' => count($data) > 0 ? $data['nbr_minutes_teleconsultation']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_minutes_teleconsultation']['limit'] : 0,
            ],
            'patients' => [
                'used' => count($data) > 0 ? $data['nbr_patients']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_patients']['limit'] : 0,
            ],
            'users' => [
                'used' => count($data) > 0 ? $data['nbr_users']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_users']['limit'] : 0,
            ],
            'storage' => [
                'used' => count($data) > 0 ? $data['nbr_storage_size']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_storage_size']['limit'] : 0,
            ],
            'sms' => [
                'used' => count($data) > 0 ? $data['nbr_sms']['count'] : 0,
                'from' => count($data) > 0 ? $data['nbr_sms']['limit'] : 0,
            ],
        ];


        return ResponseBuilder::success($stats);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/stats/evalpatients/{filter?}",
     *   summary="Get stats for Evaluation Patients section",
     *   tags={"STATS"},
     *   @OA\Parameter(
     *         name="filter",
     *         in="path",
     *         required=false,
     *         description="whether to get stats for this week, this month or this year"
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
    public function getEvalPatients(Request $request, $filter = 'week')
    {
        if (!in_array($filter, ["week", "month", "year"])) {
            return ResponseBuilder::asError(401)->withMessage('The /stats/{filter} values should be one of the following: today, week, month, Year')->build();
        }

        $now = Carbon::now();

        switch ($filter) {
            case 'month':
                $patients = Patient::whereDate('created_at', '>=', $now->startOfMonth())->whereDate('created_at', '<=',
                    $now->endOfMonth())->get()->groupBy(function ($item) {
                    return Carbon::parse($item->created_at)->format('d');
                });
                for ($i = 1; $i <= Carbon::now()->endOfMonth()->format('d'); $i++) {
                    $formattedPatients[] = [
                        'name' => $i,
                        'nbrPatients' => count($patients->get(sprintf('%02d', $i), []))
                    ];
                }
                break;
            case 'year':
                $patients = Patient::whereDate('created_at', '>=', $now->startOfYear())->whereDate('created_at', '<=',
                    $now->endOfYear())->get()->groupBy(function ($item) {
                    return Carbon::parse($item->created_at)->format('F');
                });
                foreach ($this->monthsOfYear as $month) {
                    $formattedPatients[] = [
                        'name' => $month,
                        'nbrPatients' => count($patients->get($month, []))
                    ];
                }
                break;
            default:
                $patients = Patient::whereDate('created_at', '>=', $now->startOfWeek())->whereDate('created_at', '<=',
                    $now->endOfWeek())->get()->groupBy(function ($item) {
                    return Carbon::parse($item->created_at)->format('l');
                });
                foreach ($this->daysOfWeek as $day) {
                    $formattedPatients[] = [
                        'name' => $day,
                        'nbrPatients' => count($patients->get($day, []))
                    ];
                }
                break;
        }

        return ResponseBuilder::success($formattedPatients);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/stats/appointements",
     *   summary="Get the next 10 appointements for a specific doctor (or all docs if no id is given)",
     *   tags={"STATS"},
     *     @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=false,
     *         description="which doctor to get appointements of"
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
    public function getDocAppointements(Request $request)
    {
        $now = Carbon::now();
        if ($request->exists('doctor_id')) {
            $user = User::find($request->get('doctor_id'));
            if (!$user) {
                return ResponseBuilder::error(401, [],
                    ['doctor_id' => 'This id doesn\'t belong to any doctor in this cabinet']);
            }
        } else {
            $user = Auth::user();
        }

        $apts = Appointment::whereIn('status', ['planned', 'waiting_room'])
            ->where('start_date', '>=', $now->copy()->startOfDay()->timestamp)
            ->whereHas('patient', function ($query) {
                return $query->whereNull('deleted_at');
            });

        if ($user->isDoctor) {
            $apts = $apts->where('doctor_id', $user->id);
        }

        $count = $apts->count();
        $apts = $apts->orderBy('start_date')->limit(10)->get();
        $results = ['data' => $apts->load(['patient', 'type']), 'total_count' => $count];

        return ResponseBuilder::success($results);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/stats/expired-appointements",
     *   summary="Get the previous 10 appointements for a specific doctor (or all docs if no id is given)",
     *   tags={"STATS"},
     *     @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=false,
     *         description="which doctor to get appointements of"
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
    public function getDocExpiredAppointements(Request $request)
    {
        $now = Carbon::now();
        if ($request->exists('doctor_id')) {
            $user = User::find($request->get('doctor_id'));
            if (!$user) {
                return ResponseBuilder::error(401, [],
                    ['doctor_id' => 'This id doesn\'t belong to any doctor in this cabinet']);
            }
        } else {
            $user = Auth::user();
        }

        $apts = Appointment::whereIn('status', ['planned', 'waiting_room'])
            ->where('start_date', '<', $now->copy()->startOfDay()->timestamp)
            ->whereHas('patient', function ($query) {
                return $query->whereNull('deleted_at');
            });

        if ($user->isDoctor) {
            $apts = $apts->where('doctor_id', $user->id);
        }

        $count = $apts->count();
        $apts = $apts->orderBy('start_date')->limit(10)->get();
        $results = ['data' => $apts->load(['patient', 'type']), 'total_count' => $count];

        return ResponseBuilder::success($results);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/wallpapers",
     *   tags={"BACKOFFICE"},
     *   summary="Get dashboard images",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getDashboardImages(Request $request): Response
    {
        $wallpapers = DashboardImage::where('active', 1);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $wallpapers = $wallpapers->where(
                'name',
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $data = ['wallpapers' => [$wallpapers->first() ? $wallpapers->first()->toArray() : null]];

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/citations",
     *   tags={"BACKOFFICE"},
     *   summary="Get citations",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getCitations(Request $request): Response
    {
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $citations = Citation::where('active', 1);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $citations = $citations->where(function ($query) use ($request) {
                $query->where('content', 'ILIKE', '%' . $request->keyword . '%')
                    ->orWhere('author', 'ILIKE', '%' . $request->keyword . '%');
            });
        }

        $data = ['citations' => $citations->inRandomOrder()->orderBy($order_by, $order)->limit(1)->get()];

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    private function filterQueryBills($query, $filter, $beforeFilter = false)
    {
        $now = Carbon::now();

        switch ($filter) {
            case 'week':
                $query = $query->whereDate('bills.created_at', '>=',
                    ($beforeFilter ? $now->copy()->subWeek()->startOfWeek() : $now->copy()->startOfWeek()))
                    ->whereDate('bills.created_at', '<=', $now->copy()->endOfWeek());
                break;
            case 'lastWeek':
                $now = $now->copy()->subWeek();
                $query = $query->whereDate('bills.created_at', '>=',
                    ($beforeFilter ? $now->copy()->subWeek()->startOfWeek() : $now->copy()->startOfWeek()))
                    ->whereDate('bills.created_at', '<=', $now->copy()->endOfWeek());
                break;
            case 'month':
                $query = $query->whereDate('bills.created_at', '>=',
                    ($beforeFilter ? $now->copy()->subMonth()->startOfMonth() : $now->copy()->startOfMonth()))
                    ->whereDate('bills.created_at', '<=', $now->copy()->endOfMonth());
                break;
            case 'lastMonth':
                $now = $now->copy()->subMonth();
                $query = $query->whereDate('bills.created_at', '>=',
                    ($beforeFilter ? $now->copy()->subMonth()->startOfMonth() : $now->copy()->startOfMonth()))
                    ->whereDate('bills.created_at', '<=', $now->copy()->endOfMonth());
                break;
            case 'year':
                $query = $query->whereDate('bills.created_at', '>=',
                    ($beforeFilter ? $now->copy()->subYear()->startOfYear() : $now->copy()->startOfYear()))
                    ->whereDate('bills.created_at', '<=', $now->copy()->endOfYear());
                break;
            case 'lastYear':
                $now = $now->copy()->subYear();
                $query = $query->whereDate('bills.created_at', '>=',
                    ($beforeFilter ? $now->copy()->subYear()->startOfYear() : $now->copy()->startOfYear()))
                    ->whereDate('bills.created_at', '<=', $now->copy()->endOfYear());
                break;
            default:
                $query = $query->whereDate('bills.created_at',
                    ($beforeFilter ? $now->copy()->subDay()->format('Y-m-d') : $now->copy()->format('Y-m-d')));
                break;
        }

        return $query;
    }

    private function calculateSubPercentages(int $current, int $before)
    {
        $percentage = 0;
        if ($current != 0 & $before != 0) {
            $percentage = ($current * 100) / $before;
            //$percentage = ($before / $current - 1) * 100;
        } elseif ($current != 0 & $before == 0) {
            //$percentage = ($current <=> $before) * 100;
            $percentage = 100;
        }
        return $percentage;
    }
}
