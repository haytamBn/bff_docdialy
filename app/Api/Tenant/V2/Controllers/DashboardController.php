<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Appointment;
use App\Bill;
use App\BillDetail;
use App\Http\Controllers\Controller;
use App\Models\Central\Organisation;
use App\Patient;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class DashboardController extends Controller
{
    /**
     * Controller Constructor.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:dashboard-list', ['only' => ['bills', 'patients', 'allowances', 'productivity']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/dashboard/bills",
     *   summary="count all paid and unpaid bills",
     *   tags={"DASHBOARD"},
     *   @OA\Parameter(
     *       name="draft",
     *       in="path",
     *       required=false,
     *       description="draft"
     *   ),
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
    public function bills(Request $request)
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

        $now = Carbon::now()->timestamp;
        $draft = $request->get('draft', 0);
        $request_start_date = $request->query('start_date', $now);
        $request_end_date = $request->query('end_date', $now);
        $start_date = Carbon::createFromTimestamp($request_start_date);
        $end_date = Carbon::createFromTimestamp($request_end_date);

        $duration = $end_date->diff($start_date, true)->format('%a');
        $insurance_array = ['CNSS' => 0, 'CNOPS' => 0, 'FAR' => 0, 'OTHERS' => 0];

        $bills = Bill::join('consultations', 'consultations.id', 'bills.consultation_id')
            ->join('patients', 'patients.id', 'consultations.patient_id')
            ->join('appointments', 'appointments.id', 'consultations.appointment_id')
            ->join('appointment_types', 'appointment_types.id', 'appointments.type_id');
        $bills = $bills
            ->where('bills.isArchived', false)
            ->where('bills.draft_mode', $draft)
            ->where('bills.status', '!=', 'canceled');

        if ($doctor_id === 'all') {
            //$active_doctors = User::where('active', true)->get()->pluck('id');
            $parents_ids = $connected_user->parents->where('active', true)->pluck('id')->toArray();
            $children_ids = $connected_user->childs->where('active', true)->pluck('id')->toArray();
            $doctor_ids = array_merge($parents_ids, $children_ids);
            $doctor_ids[] = $connected_user->id;
            $bills = $bills->whereIn('consultations.doctor_id', $doctor_ids);
        } else {
            $bills = $bills->where('consultations.doctor_id', $doctor_id);
        }

        $bills = $bills->whereDate('bills.created_at', '>=', $start_date->toDateString())->whereDate('bills.created_at',
            '<=', $end_date->toDateString());

        $bills_not_paid_graph = clone $bills;
        $bills_not_paid_graph = $bills_not_paid_graph->where(function ($query) {
            $query->where('bills.status', 'pending')
                ->orWhere('bills.status', 'partial_payment');
        });
        $bills_paid_graph = clone $bills;
        $bills_paid_graph = $bills_paid_graph->where(function ($query) {
            $query->where('bills.status', 'paid')
                ->orWhere('bills.status', 'partial_payment');
        });

        $partial_bills_not_paid_graph = $this->granularity($bills_not_paid_graph, $start_date, $end_date, $duration);
        $partial_bills_paid_graph = $this->granularity($bills_paid_graph, $start_date, $end_date, $duration, true);

        $bills_not_paid = clone $bills;
        $bills_not_paid = $bills_not_paid->where('bills.status', 'pending');

        $bills_paid = clone $bills;
        $bills_paid = $bills_paid->where('bills.status', 'paid');

        $bills_partially_paid = clone $bills;
        $bills_partially_paid = $bills_partially_paid->where('bills.status', 'partial_payment');

        $totalBillsNotPaid = 0;
        $totalBillsPaid = 0;
        $totalBillsPartiallyPaid = 0;
        $totalBillsPartiallyNotPaid = 0;
        $bills_not_paid = $bills_not_paid->get("bills.*");
        $bills_paid = $bills_paid->get("bills.*");
        $bills_partially_paid = $bills_partially_paid->get("bills.*");
        $bills_not_paid_count = 0;
        $bills_paid_count = 0;
        $bills_partially_paid_count = 0;


        foreach ($bills_not_paid as $bill_not_paid) {
            $bills_not_paid_count++;
            $totalBillsNotPaid += $bill_not_paid->total;
            $insurance_array = $this->insuranceBillsCounter($bill_not_paid, $insurance_array);
        }

        foreach ($bills_partially_paid as $bill_partially_paid) {
            $bills_partially_paid_count++;
            $totalBillsPartiallyNotPaid += $bill_partially_paid->total;
            $bills_partially_paid_arr = $this->toArray($bill_partially_paid)['bill_payments'];
            foreach ($bills_partially_paid_arr as $bill_partially_paid_arr) {
                $totalBillsPartiallyPaid += $bill_partially_paid_arr['total_paid'];
                $totalBillsPartiallyNotPaid -= $bill_partially_paid_arr['total_paid'];
            }
            $insurance_array = $this->insuranceBillsCounter($bill_partially_paid, $insurance_array);
        }

        foreach ($bills_paid as $bill_paid) {
            $bills_paid_count++;
            $totalBillsPaid += $bill_paid->total;
            $insurance_array = $this->insuranceBillsCounter($bill_paid, $insurance_array);
        }

        $insuranceTotal = $insurance_array['CNSS'] + $insurance_array['CNOPS'] + $insurance_array['FAR'] + $insurance_array['OTHERS'];
        $cnss = $insuranceTotal === 0 ? 0 : $insurance_array['CNSS'] * 100 / $insuranceTotal;
        $cnops = $insuranceTotal === 0 ? 0 : $insurance_array['CNOPS'] * 100 / $insuranceTotal;
        $far = $insuranceTotal === 0 ? 0 : $insurance_array['FAR'] * 100 / $insuranceTotal;
        $others = $insuranceTotal === 0 ? 0 : $insurance_array['OTHERS'] * 100 / $insuranceTotal;
        $insurance_count = [
            ['name' => 'CNSS', 'value' => $cnss],
            ['name' => 'CNOPS', 'value' => $cnops],
            ['name' => 'FAR', 'value' => $far],
            ['name' => 'OTHERS', 'value' => $others]
        ];

        $allBills = $totalBillsPaid + $totalBillsNotPaid + $totalBillsPartiallyNotPaid + $totalBillsPartiallyPaid;
        $allBillsNotPaid = $totalBillsNotPaid + $totalBillsPartiallyNotPaid;

        $billsData = ['all_bills_not_paid' => $allBillsNotPaid, 'all_bills' => $allBills];
        $billsDataGraph = [
            'bills_not_paid_graph' => $partial_bills_not_paid_graph, 'bills_paid_graph' => $partial_bills_paid_graph
        ];
        $billsCount = [
            'total_bills_not_paid' => $totalBillsNotPaid, 'total_bills_not_paid_count' => $bills_not_paid_count,
            'total_bills_paid' => $totalBillsPaid, 'total_bills_paid_count' => $bills_paid_count,
            'total_bills_partially_not_paid' => $totalBillsPartiallyNotPaid,
            'total_bills_partially_paid' => $totalBillsPartiallyPaid,
            'total_bills_partially_paid_count' => $bills_partially_paid_count
        ];
        $insuranceData = ['insurances' => $insurance_count];


        $data = array_merge($billsData, $billsCount, $billsDataGraph, $insuranceData);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Bill toArray.
     */
    public function toArray(Bill $bill)
    {
        $bill_payments = [];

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
            'status' => $bill->status,
            'total' => $bill->total,
            'bill_payments' => $bill_payments,
            'created_at' => Carbon::parse($bill->created_at)->timestamp,
            'updated_at' => Carbon::parse($bill->updated_at)->timestamp,
        ];

        return $data;
    }

    /**
     * Period granularity.
     */
    public function granularity($bills, $start_date, $end_date, int $duration, $is_paid = false): array
    {
        $results = [];
        $results_am = [];
        $results_pm = [];
        $period = CarbonPeriod::create($start_date, $end_date);
        $dates = [];
        $bills = $bills->orderBy('bills.created_at', 'asc')->get("bills.*");

        if ($duration <= 1) {
            $type = 'hourly';
            $period_day = $period->start;
            for ($i = 23; $i >= 0; $i--) {
                $dates[][] = date('H', strtotime($period_day));
                $period_day->addHour();
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculation($bills, $period, $is_paid, true);
                $results[$period[0] . 'h'] = (string) $total['count'];
                if ($period[0] < 12) {
                    $results_am[$period[0] . 'am'] = (string) $total['am'];
                } else {
                    $results_pm[$period[0] . 'pm'] = (string) $total['pm'];
                }
            }
        } elseif ($duration <= 30) {
            $type = 'daily';
            foreach ($period as $date) {
                $dates[][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculation($bills, $period, $is_paid);
                $results[$period[0]] = (string) $total['count'];
                $results_am[$period[0]] = (string) $total['am'];
                $results_pm[$period[0]] = (string) $total['pm'];
            }
        } elseif ($duration <= 90) {
            $type = 'weekly';
            $i = 1;
            foreach ($period as $date) {
                if ($date->format('D') === 'Sat') {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculation($bills, $period, $is_paid);
                $results[$period[0]] = (string) $total['count'];
                $results_am[$period[0]] = (string) $total['am'];
                $results_pm[$period[0]] = (string) $total['pm'];
            }
        } elseif ($duration <= 360) {
            $type = 'monthly';
            $i = 1;
            foreach ($period as $date) {
                if ($date->format('d') === '01') {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculation($bills, $period, $is_paid);
                $month = date('m-Y', strtotime($period[0]));
                $results[$month] = (string) $total['count'];
                $results_am[$month] = (string) $total['am'];
                $results_pm[$month] = (string) $total['pm'];
            }
        } elseif ($duration <= 720) {
            $type = 'quarterly';
            $i = 1;
            foreach ($period as $date) {
                if (($date->format('d-m') === '01-01') || ($date->format('d-m') === '01-04') || ($date->format('d-m') === '01-07') || ($date->format('d-m') === '01-10')) {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculation($bills, $period, $is_paid);
                $month = date('m-Y', strtotime($period[0]));
                $results[$month] = (string) $total['count'];
                $results_am[$month] = (string) $total['am'];
                $results_pm[$month] = (string) $total['pm'];
            }
        } elseif ($duration <= 1440) {
            $type = 'half-yearly';
            $i = 1;
            foreach ($period as $date) {
                if (($date->format('d-m') === '01-01') || ($date->format('d-m') === '01-07')) {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculation($bills, $period, $is_paid);
                $month = date('m-Y', strtotime($period[0]));
                $results[$month] = (string) $total['count'];
                $results_am[$month] = (string) $total['am'];
                $results_pm[$month] = (string) $total['pm'];
            }
        } else {
            $type = 'yearly';
            $i = 1;
            foreach ($period as $date) {
                if (($date->format('d-m') === '01-01')) {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculation($bills, $period, $is_paid);
                $year = date('Y', strtotime($period[0]));
                $results[$year] = (string) $total['count'];
                $results_am[$year] = (string) $total['am'];
                $results_pm[$year] = (string) $total['pm'];
            }
        }

        return ['type' => $type, 'data' => $results, 'am' => $results_am, 'pm' => $results_pm];
    }

    public function granularityCalculation($bills, $period, $is_paid = false, $isHourly = false)
    {
        $total = 0;
        $total_am = 0;
        $total_pm = 0;
        $cloned_bills = clone $bills;
        if ($isHourly) {
            $cloned_bills = $cloned_bills->filter(function ($item) use ($period) {
                return in_array(date('H', strtotime($item->created_at)), $period);
            })->values();
        } else {
            $cloned_bills = $cloned_bills->filter(function ($item) use ($period) {
                return in_array(date('d-m-Y', strtotime($item->created_at)), $period);
            })->values();
        }

        foreach ($cloned_bills as $bill) {
            $isAm = date('H', strtotime($bill->created_at)) < 12;
            if ($bill->status === "partial_payment") {
                if ($is_paid) {
                    $bills_partially = $this->toArray($bill)['bill_payments'];
                    foreach ($bills_partially as $bill_partially) {
                        $total += $bill_partially['total_paid'];
                        if ($isAm) {
                            $total_am += $bill_partially['total_paid'];
                        } else {
                            $total_pm += $bill_partially['total_paid'];
                        }
                    }
                } else {
                    $total += $bill->total;
                    if ($isAm) {
                        $total_am += $bill->total;
                    } else {
                        $total_pm += $bill->total;
                    }
                    $bills_partially = $this->toArray($bill)['bill_payments'];
                    foreach ($bills_partially as $bill_partially) {
                        $total -= $bill_partially['total_paid'];
                        if ($isAm) {
                            $total_am -= $bill_partially['total_paid'];
                        } else {
                            $total_pm -= $bill_partially['total_paid'];
                        }
                    }
                }
            } else {
                if ($isAm) {
                    $total_am += $bill->total;
                } else {
                    $total_pm += $bill->total;
                }
                $total += $bill->total;
            }
        }

        return ['count' => $total, 'am' => $total_am, 'pm' => $total_pm];
    }

    public function insuranceBillsCounter($bill, $insurance_array)
    {
        if ($bill && $bill->consultation && $bill->consultation->patient) {
            $org = Organisation::find($bill->consultation->patient->organization_id);
            if (!is_null($org)) {
                if ($org->name == 'CNSS') {
                    $insurance_array['CNSS']++;
                } elseif ($org->name == 'CNOPS') {
                    $insurance_array['CNOPS']++;
                } elseif ($org->name == 'FAR') {
                    $insurance_array['FAR']++;
                } else {
                    $insurance_array['OTHERS']++;
                }
            }
        }
        return $insurance_array;
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/dashboard/patients",
     *   summary="dashboard patients tab",
     *   tags={"DASHBOARD"},
     *   @OA\Parameter(
     *       name="draft",
     *       in="path",
     *       required=false,
     *       description="draft"
     *   ),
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
    public function patients(Request $request)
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

        $now = Carbon::now()->timestamp;
        $draft = $request->get('draft', 0);
        $request_start_date = $request->query('start_date', $now);
        $request_end_date = $request->query('end_date', $now);
        $start_date = Carbon::createFromTimestamp($request_start_date);
        $end_date = Carbon::createFromTimestamp($request_end_date);

        $duration = $end_date->diff($start_date, true)->format('%a');

        $all_patients = Patient::where('archived', false);
        $patients = clone $all_patients;
        $patients = $patients->whereDate('created_at', '>=', $start_date)->whereDate('created_at', '<=', $end_date);
        $patients = $patients->get();

        $all_patients_counter = $all_patients->count();
        $male_counter = 0;
        $female_counter = 0;
        $age_array = [
            'a0-6m' => 0, 'a6m-1' => 0, 'a1-3' => 0, 'a3-12' => 0, 'a12-18' => 0, 'a18-25' => 0, 'a25-35' => 0,
            'a35-45' => 0, 'a45-60' => 0, 'a60' => 0
        ];
        $insurance_array = ['CNSS' => 0, 'CNOPS' => 0, 'FAR' => 0, 'OTHERS' => 0];
        foreach ($patients as $patient) {
            $org = Organisation::find($patient->organization_id);
            if (!is_null($org)) {
                if ($org->name == 'CNSS') {
                    $insurance_array['CNSS']++;
                } elseif ($org->name == 'CNOPS') {
                    $insurance_array['CNOPS']++;
                } elseif ($org->name == 'FAR') {
                    $insurance_array['FAR']++;
                } else {
                    $insurance_array['OTHERS']++;
                }
            }
            if (!is_null($patient->birth_date)) {
                $patient_age = $patient->birth_date;
                $age = Carbon::parse($patient_age)->age;
                if ($age < 1) {
                    $months = Carbon::parse($patient_age)->diff(Carbon::now())->m;
                    if ($months < 6) {
                        $age_array['a0-6m']++;
                    } else {
                        $age_array['a6m-1']++;
                    }
                } elseif ($age < 3) {
                    $age_array['a1-3']++;
                } elseif ($age < 12) {
                    $age_array['a3-12']++;
                } elseif ($age < 18) {
                    $age_array['a12-18']++;
                } elseif ($age < 25) {
                    $age_array['a18-25']++;
                } elseif ($age < 35) {
                    $age_array['a25-35']++;
                } elseif ($age < 45) {
                    $age_array['a35-45']++;
                } elseif ($age < 60) {
                    $age_array['a45-60']++;
                } else {
                    $age_array['a60']++;
                }
            }
            if ($patient->civility == 'male') {
                $male_counter++;
            } elseif ($patient->civility == 'female') {
                $female_counter++;
            }
        }

        $patients_counter = $female_counter + $male_counter;

        $age_data = [
            ['name' => '6m', 'value' => $age_array['a0-6m']],
            ['name' => '6m-1', 'value' => $age_array['a6m-1']],
            ['name' => '1-3', 'value' => $age_array['a1-3']],
            ['name' => '3-12', 'value' => $age_array['a3-12']],
            ['name' => '12-18', 'value' => $age_array['a12-18']],
            ['name' => '18-25', 'value' => $age_array['a18-25']],
            ['name' => '25-35', 'value' => $age_array['a25-35']],
            ['name' => '35-45', 'value' => $age_array['a35-45']],
            ['name' => '45-60', 'value' => $age_array['a45-60']],
            ['name' => '60', 'value' => $age_array['a60']]
        ];
        $gender_data = [
            ['name' => 'males', 'value' => $male_counter], ['name' => 'females', 'value' => $female_counter]
        ];

        $insuranceTotal = $insurance_array['CNSS'] + $insurance_array['CNOPS'] + $insurance_array['FAR'] + $insurance_array['OTHERS'];
        $cnss = $insuranceTotal === 0 ? 0 : $insurance_array['CNSS'] * 100 / $insuranceTotal;
        $cnops = $insuranceTotal === 0 ? 0 : $insurance_array['CNOPS'] * 100 / $insuranceTotal;
        $far = $insuranceTotal === 0 ? 0 : $insurance_array['FAR'] * 100 / $insuranceTotal;
        $others = $insuranceTotal === 0 ? 0 : $insurance_array['OTHERS'] * 100 / $insuranceTotal;
        $insurance_data = [
            ['name' => 'CNSS', 'value' => $cnss],
            ['name' => 'CNOPS', 'value' => $cnops],
            ['name' => 'FAR', 'value' => $far],
            ['name' => 'OTHERS', 'value' => $others]
        ];

        $data = [
            'gender' => $gender_data, 'age' => $age_data, 'insurances' => $insurance_data,
            'patients_counter' => $patients_counter, 'all_patients_counter' => $all_patients_counter
        ];
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/dashboard/allowances",
     *   summary="dashboard allowances tab",
     *   tags={"DASHBOARD"},
     *   @OA\Parameter(
     *       name="draft",
     *       in="path",
     *       required=false,
     *       description="draft"
     *   ),
     *   @OA\Parameter(
     *       name="doctor_id",
     *       in="path",
     *       required=true,
     *       description="doctor_id"
     *   ),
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
    public function allowances(Request $request)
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

        $now = Carbon::now()->timestamp;
        $draft = $request->get('draft', 0);
        $request_start_date = $request->query('start_date', $now);
        $request_end_date = $request->query('end_date', $now);
        $start_date = Carbon::createFromTimestamp($request_start_date);
        $end_date = Carbon::createFromTimestamp($request_end_date);

        $doctor_id = $request->doctor_id;

        $duration = $end_date->diff($start_date, true)->format('%a');

        $billDetails = BillDetail::whereHas('bill',
            function ($query) use ($draft, $start_date, $end_date, $doctor_id, $connected_user) {
                if ($doctor_id === 'all') {
                    // $active_doctors = User::where('active', true)->get()->pluck('id');
                    $parents_ids = $connected_user->parents->where('active', true)->pluck('id')->toArray();
                    $children_ids = $connected_user->childs->where('active', true)->pluck('id')->toArray();
                    $doctor_ids = array_merge($parents_ids, $children_ids);
                    $doctor_ids[] = $connected_user->id;
                    return $query
                        ->whereHas('consultation', function ($q) use ($doctor_ids) {
                            $q->whereIn('doctor_id', $doctor_ids);
                        })
                        ->where('isArchived', false)
                        ->where('draft_mode', $draft)
                        ->where('status', 'paid')
                        ->whereDate('created_at', '>=', $start_date->toDateString())
                        ->whereDate('created_at', '<=', $end_date->toDateString());
                }

                return $query
                    ->whereHas('consultation', function ($q) use ($doctor_id) {
                        $q->where('doctor_id', $doctor_id);
                    })
                    ->where('isArchived', false)
                    ->where('draft_mode', $draft)
                    ->where('status', 'paid')
                    ->whereDate('created_at', '>=', $start_date->toDateString())
                    ->whereDate('created_at', '<=', $end_date->toDateString());
            });

        $billDetails = $billDetails->where('category', 'allowance')->get();

        $appointments_type = $this->appointmentsType($request_start_date, $request_end_date, $doctor_id,
            $connected_user);
        $allowances_revenues = $this->allowancesRevenues($billDetails);
        $allowances_count = $this->allowancesCount($billDetails);

        $data = [
            'type_consultations' => $appointments_type, 'allowances_revenues' => $allowances_revenues,
            'allowances_count' => $allowances_count
        ];
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    public function appointmentsType($request_start_date, $request_end_date, $doctor_id, $connected_user)
    {
        if ($doctor_id === 'all') {
            // $activeDoctors = User::where('active', true)->get()->pluck('id');
            $parents_ids = $connected_user->parents->where('active', true)->pluck('id')->toArray();
            $children_ids = $connected_user->childs->where('active', true)->pluck('id')->toArray();
            $doctor_ids = array_merge($parents_ids, $children_ids);
            $doctor_ids[] = $connected_user->id;
            $appointments = Appointment::whereIn('doctor_id', $doctor_ids)->where('status', 'finished');
        } else {
            $appointments = Appointment::where('doctor_id', $doctor_id)->where('status', 'finished');
        }
        $appointments_type = $appointments->whereBetween('start_date', [$request_start_date, $request_end_date])->get();

        return $appointments_type->groupBy('type.name')->map(function ($type) {
            $color = $type->first()->type->color;
            return ['count' => $type->count(), 'color' => $color];
        });
    }

    public function allowancesRevenues($billDetails)
    {
        return $billDetails->groupBy(function ($item) {
            return $item->name ?? $item->product()->withTrashed()->first()->name;
        })->map(function ($allowance) {
            return $allowance->sum('price');
        });
    }

    public function allowancesCount($billDetails)
    {
        return $billDetails->groupBy(function ($item) {
            return $item->name ?? $item->product()->withTrashed()->first()->name;
        })->map(function ($allowance) {
            return $allowance->count();
        });
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/dashboard/productivity",
     *   summary="dashboard productivity tab",
     *   tags={"DASHBOARD"},
     *   @OA\Parameter(
     *       name="draft",
     *       in="path",
     *       required=false,
     *       description="draft"
     *   ),
     *   @OA\Parameter(
     *       name="doctor_id",
     *       in="path",
     *       required=true,
     *       description="doctor_id"
     *   ),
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
    public function productivity(Request $request)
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

        $now = Carbon::now()->timestamp;
        $draft = $request->get('draft', 0);
        $request_start_date = $request->query('start_date', $now);
        $request_end_date = $request->query('end_date', $now);
        $start_date = Carbon::createFromTimestamp($request_start_date);
        $end_date = Carbon::createFromTimestamp($request_end_date);
        $duration = $end_date->diff($start_date, true)->format('%a');

        $doctor_id = $request->doctor_id;
        if ($doctor_id === 'all') {
            // $activeDoctors = User::where('active', true)->get()->pluck('id');
            $parents_ids = $connected_user->parents->where('active', true)->pluck('id')->toArray();
            $children_ids = $connected_user->childs->where('active', true)->pluck('id')->toArray();
            $doctor_ids = array_merge($parents_ids, $children_ids);
            $doctor_ids[] = $connected_user->id;
            $appointments = Appointment::whereIn('doctor_id', $doctor_ids)->where('status', 'finished');
        } else {
            $appointments = Appointment::where('doctor_id', $doctor_id)->where('status', 'finished');
        }
        $appointments = $appointments->whereBetween('start_date', [$request_start_date, $request_end_date]);
        $appointments_canceled = clone $appointments;
        $appointments_canceled = $appointments_canceled->where('status', 'canceled')->get();
        $appointments_all = clone $appointments;
        $appointments_all = $appointments_all->get();
        $appointments_finished = clone $appointments;
        $appointments_finished = $appointments_finished->where('status', 'finished');

        $productivity_graph = $this->granularityProductivity($appointments_finished, $start_date, $end_date, $duration);

        $appointments_all_count = $appointments_all->count();
        $appointments_canceled_count = $appointments_canceled->count();

        $statistics_data = [
            'canceled_appointments_count' => $appointments_canceled_count,
            'all_appointments_count' => $appointments_all_count
        ];
        $data = ['statistics' => $statistics_data, 'productivity_graph' => $productivity_graph];

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Period granularity.
     */
    public function granularityProductivity($appointments, $start_date, $end_date, int $duration): array
    {
        $results = [];
        $results_am = [];
        $results_pm = [];
        $period = CarbonPeriod::create($start_date, $end_date);
        $dates = [];
        $appointments = $appointments->orderBy('start_date', 'asc')->get();

        if ($duration <= 1) {
            $type = 'hourly';
            $period_day = $period->start;
            for ($i = 23; $i >= 0; $i--) {
                $dates[][] = date('H', strtotime($period_day));
                $period_day->addHour();
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculationProductivity($appointments, $period, true);
                $results[$period[0] . 'h'] = (string) $total['count'];
                if ($period[0] < 12) {
                    $results_am[$period[0] . 'am'] = (string) $total['am'];
                } else {
                    $results_pm[$period[0] . 'pm'] = (string) $total['pm'];
                }
            }
        } elseif ($duration <= 30) {
            $type = 'daily';
            foreach ($period as $date) {
                $dates[][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculationProductivity($appointments, $period);
                $results[$period[0]] = (string) $total['count'];
                $results_am[$period[0]] = (string) $total['am'];
                $results_pm[$period[0]] = (string) $total['pm'];
            }
        } elseif ($duration <= 90) {
            $type = 'weekly';
            $i = 1;
            foreach ($period as $date) {
                if ($date->format('D') === 'Sat') {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculationProductivity($appointments, $period);
                $results[$period[0]] = (string) $total['count'];
                $results_am[$period[0]] = (string) $total['am'];
                $results_pm[$period[0]] = (string) $total['pm'];
            }
        } elseif ($duration <= 360) {
            $type = 'monthly';
            $i = 1;
            foreach ($period as $date) {
                if ($date->format('d') === '01') {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculationProductivity($appointments, $period);
                $month = date('m-Y', strtotime($period[0]));
                $results[$month] = (string) $total['count'];
                $results_am[$month] = (string) $total['am'];
                $results_pm[$month] = (string) $total['pm'];
            }
        } elseif ($duration <= 720) {
            $type = 'quarterly';
            $i = 1;
            foreach ($period as $date) {
                if (($date->format('d-m') === '01-01') || ($date->format('d-m') === '01-04') || ($date->format('d-m') === '01-07') || ($date->format('d-m') === '01-10')) {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculationProductivity($appointments, $period);
                $month = date('m-Y', strtotime($period[0]));
                $results[$month] = (string) $total['count'];
                $results_am[$month] = (string) $total['am'];
                $results_pm[$month] = (string) $total['pm'];
            }
        } elseif ($duration <= 1440) {
            $type = 'half-yearly';
            $i = 1;
            foreach ($period as $date) {
                if (($date->format('d-m') === '01-01') || ($date->format('d-m') === '01-07')) {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculationProductivity($appointments, $period);
                $month = date('m-Y', strtotime($period[0]));
                $results[$month] = (string) $total['count'];
                $results_am[$month] = (string) $total['am'];
                $results_pm[$month] = (string) $total['pm'];
            }
        } else {
            $type = 'yearly';
            $i = 1;
            foreach ($period as $date) {
                if (($date->format('d-m') === '01-01')) {
                    $i++;
                }
                $dates[$i][] = date('d-m-Y', strtotime($date));
            }
            foreach ($dates as $period) {
                $total = $this->granularityCalculationProductivity($appointments, $period);
                $year = date('Y', strtotime($period[0]));
                $results[$year] = (string) $total['count'];
                $results_am[$year] = (string) $total['am'];
                $results_pm[$year] = (string) $total['pm'];
            }
        }

        return ['type' => $type, 'data' => $results, 'am' => $results_am, 'pm' => $results_pm];
    }

    public function granularityCalculationProductivity($appointments, $period, $isHourly = false)
    {
        $cloned_appointments = clone $appointments;
        if ($isHourly) {
            $cloned_appointments = $cloned_appointments->filter(function ($item) use ($period) {
                return in_array(date('H', $item->start_date), $period);
            });
        } else {
            $cloned_appointments = $cloned_appointments->filter(function ($item) use ($period) {
                return in_array(date('d-m-Y', strtotime(Carbon::createFromTimestamp($item->start_date))), $period);
            });
        }
        $cloned_appointments_am = clone $cloned_appointments;
        $cloned_appointments_pm = clone $cloned_appointments;
        $cloned_appointments_am = $cloned_appointments_am->filter(function ($item) {
            return date('H', $item->start_date) < 12;
        });
        $cloned_appointments_pm = $cloned_appointments_pm->filter(function ($item) {
            return date('H', $item->start_date) > 12;
        });

        return [
            'count' => $cloned_appointments->values()->count(), 'am' => $cloned_appointments_am->values()->count(),
            'pm' => $cloned_appointments_pm->values()->count()
        ];

    }
}
