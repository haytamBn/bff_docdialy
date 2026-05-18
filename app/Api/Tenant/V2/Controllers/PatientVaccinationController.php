<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\ScheduleVaccinationNotificationsJob;
use App\Patient;
use App\PatientVaccination;
use App\Vaccination;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class PatientVaccinationController extends Controller
{
    /**
     * Controller constructor.
     */
    function __construct()
    {
        $this->middleware('permission:vaccination-list', ['only' => ['storeOrUpdate', 'index', 'show']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/patients/{patient_id}/vaccinations",
     *   tags={"VACCINATION"},
     *   summary="Get vaccination types",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function index(Request $request, $patient_id): Response
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $patient = Patient::find($patient_id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        $birthdate = $patient->birth_date ? Carbon::parse($patient->birth_date) : null;
        if (!$birthdate) {
            return ResponseBuilder::asSuccess(200)->withMessage('patient_does_not_have_birthday')->build();
        }

        $vaccinations = Vaccination::withTrashed()
            ->where('user_id', auth()->id())
            ->where(function ($query) use ($patient_id) {
                $query->where(function ($q) {
                    $q->whereNull('deleted_at')
                        ->where('is_active', true);
                })->orWhere(function ($q) use ($patient_id) {
                    $q->where(function ($q2) {
                        $q2->where('is_active', false)
                            ->orWhereNotNull('deleted_at');
                    })->whereHas('patientVaccination', function ($q3) use ($patient_id) {
                        $q3->where('patient_id', $patient_id);
                    });
                });
            })->with([
                'patientVaccination' => function ($query) use ($patient_id) {
                    $query->where('patient_id', $patient_id);
                }
            ]);

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $vaccinations = $vaccinations
                ->where('name', 'ILIKE', "%{$keyword}%")
                ->orWhereHas('patientVaccination', function ($query) use ($keyword, $patient_id) {
                    $query->where('patient_id', $patient_id)
                        ->where('lot_number', 'ILIKE', "%{$keyword}%");
                });
        }

        if ($request->filled('status')) {
            $status = $request->status;

            switch ($status) {
                case 'refused':
                case 'contraindicated':
                case 'done':
                    $vaccinations = $vaccinations->whereHas('patientVaccination',
                        function ($query) use ($status, $patient_id) {
                            $query->where('patient_id', $patient_id)
                                ->where('status', '!=', 'pending')->where('status', $status);
                        });
                    break;
                case 'late':
                    if ($birthdate instanceof Carbon) {
                        $now = now()->toDateTimeString();

                        $vaccinations = $vaccinations->where(function ($q) use ($patient_id, $birthdate, $now) {
                            $q->whereHas('patientVaccination', function ($pv) use ($patient_id, $now, $birthdate) {
                                $pv->where('patient_id', $patient_id)
                                    ->where('status', 'pending')
                                    ->whereRaw("
                                       ? > (
                                           COALESCE(to_timestamp(patient_vaccinations.expected_date),
                                               COALESCE(?::date, ?)
                                               + (COALESCE(patient_vaccinations.age_years, vaccinations.age_years) || ' years')::interval
                                               + (COALESCE(patient_vaccinations.age_months, vaccinations.age_months) || ' months')::interval
                                               + (COALESCE(patient_vaccinations.age_days, vaccinations.age_days) || ' days')::interval
                                           )
                                           + COALESCE(patient_vaccinations.margin, vaccinations.margin) * '1 day'::interval
                                       )
                                   ", [$now, $birthdate, $now]);
                            });
                            $q->orWhere(function ($q2) use ($patient_id, $birthdate, $now) {
                                $q2->whereDoesntHave('patientVaccination', function ($pv) use ($patient_id) {
                                    $pv->where('patient_id', $patient_id);
                                })
                                    ->whereRaw("
                                        ? > (
                                            COALESCE(?::date, ?)
                                            + (age_years || ' years')::interval
                                            + (age_months || ' months')::interval
                                            + (age_days || ' days')::interval
                                            + (margin || ' days')::interval
                                        )
                                    ", [$now, $birthdate, $now]);
                            });
                        });
                    }
                    break;

                case 'upcoming':
                    if ($birthdate instanceof Carbon) {
                        $now = now()->toDateTimeString();

                        $vaccinations = $vaccinations->where(function ($q) use ($patient_id, $birthdate, $now) {
                            $q->whereHas('patientVaccination', function ($pv) use ($patient_id, $now, $birthdate) {
                                $pv->where('patient_id', $patient_id)
                                    ->where('status', 'pending')
                                    ->whereRaw("
                                       ? BETWEEN
                                       (
                                            COALESCE(to_timestamp(patient_vaccinations.expected_date),
                                                COALESCE(?::date, ?)
                                                + (COALESCE(patient_vaccinations.age_years, vaccinations.age_years) || ' years')::interval
                                                + (COALESCE(patient_vaccinations.age_months, vaccinations.age_months) || ' months')::interval
                                                + (COALESCE(patient_vaccinations.age_days, vaccinations.age_days) || ' days')::interval
                                            )
                                            - COALESCE(patient_vaccinations.threshold, vaccinations.threshold) * '1 day'::interval
                                        )
                                       AND
                                       (
                                            COALESCE(to_timestamp(patient_vaccinations.expected_date),
                                                COALESCE(?::date, ?)
                                                + (COALESCE(patient_vaccinations.age_years, vaccinations.age_years) || ' years')::interval
                                                + (COALESCE(patient_vaccinations.age_months, vaccinations.age_months) || ' months')::interval
                                                + (COALESCE(patient_vaccinations.age_days, vaccinations.age_days) || ' days')::interval
                                            )
                                            + COALESCE(patient_vaccinations.margin, vaccinations.margin) * '1 day'::interval
                                        )
                                   ", [$now, $birthdate, $now, $birthdate, $now]);
                            });
                            $q->orWhere(function ($q2) use ($patient_id, $birthdate, $now) {
                                $q2->whereDoesntHave('patientVaccination', function ($pv) use ($patient_id) {
                                    $pv->where('patient_id', $patient_id);
                                })
                                    ->whereRaw("
                                        ? BETWEEN
                                        (
                                            COALESCE(?::date, ?)
                                            + (age_years || ' years')::interval
                                            + (age_months || ' months')::interval
                                            + (age_days || ' days')::interval
                                            - (threshold || ' days')::interval
                                        )
                                        AND
                                        (
                                            COALESCE(?::date, ?)
                                            + (age_years || ' years')::interval
                                            + (age_months || ' months')::interval
                                            + (age_days || ' days')::interval
                                            + (margin || ' days')::interval
                                        )
                                    ", [$now, $birthdate, $now, $birthdate, $now]);
                            });
                        });
                    }
                    break;

                case 'not_required':
                    if ($birthdate instanceof Carbon) {
                        $now = now()->toDateTimeString();

                        $vaccinations = $vaccinations->where(function ($q) use ($patient_id, $birthdate, $now) {
                            $q->whereHas('patientVaccination', function ($pv) use ($patient_id, $now, $birthdate) {
                                $pv->where('patient_id', $patient_id)
                                    ->where('status', 'pending')
                                    ->whereRaw("
                                       ? < (
                                           COALESCE(to_timestamp(patient_vaccinations.expected_date),
                                               COALESCE(?::date, ?)
                                               + (COALESCE(patient_vaccinations.age_years, vaccinations.age_years) || ' years')::interval
                                               + (COALESCE(patient_vaccinations.age_months, vaccinations.age_months) || ' months')::interval
                                               + (COALESCE(patient_vaccinations.age_days, vaccinations.age_days) || ' days')::interval
                                           )
                                           - COALESCE(patient_vaccinations.threshold, vaccinations.threshold) * '1 day'::interval
                                       )
                                   ", [$now, $birthdate, $now]);
                            });
                            $q->orWhere(function ($q2) use ($patient_id, $birthdate, $now) {
                                $q2->whereDoesntHave('patientVaccination', function ($pv) use ($patient_id) {
                                    $pv->where('patient_id', $patient_id);
                                })
                                    ->whereRaw("
                                        ? < (
                                            COALESCE(?::date, ?)
                                            + (age_years || ' years')::interval
                                            + (age_months || ' months')::interval
                                            + (age_days || ' days')::interval
                                            - (threshold || ' days')::interval
                                        )
                                    ", [$now, $birthdate, $now]);
                            });
                        });
                    }
                    break;
                default:
                    $status = null;
                    break;
            }
        }

        if ($request->filled('age_years')) {
            $vaccinations = $vaccinations
                ->where('age_years', $request->age_years);
        }

        if ($request->filled('age_months')) {
            $vaccinations = $vaccinations
                ->where('age_months', $request->age_months);
        }

        if ($request->filled('age_days')) {
            $vaccinations = $vaccinations
                ->where('age_days', $request->age_days);
        }

        $listVaccinations = $vaccinations
            ->orderBy('age_years')
            ->orderBy('age_months')
            ->orderBy('age_days')
            ->orderBy($order_by, $order)
            ->paginate($offset, ['*'], 'page', $page);
        $grouped = [];

        foreach ($listVaccinations as $vaccination) {
            $item = $vaccination->toArrayWithPatientVaccination($patient, $status ?? null);
            $years = (int) ($item['age_years'] ?? 0);
            $months = (int) ($item['age_months'] ?? 0);
            $days = (int) ($item['age_days'] ?? 0);
            $totalMonths = ($years * 12) + $months + (int) ($days / 30);
            $grouped[$totalMonths][] = $item;
        }

        $data = [
            'data' => $grouped,
            'current_page' => $listVaccinations->currentPage(),
            'last_page' => $listVaccinations->lastPage(),
            'per_page' => $listVaccinations->perPage(),
            'total' => $listVaccinations->total(),
            'order_by' => $order_by,
            'order' => $order,
        ];

        /*
        foreach ($listVaccinations as $key => $vaccination) {
            $listVaccinations[$key] = $vaccination->toArrayWithPatientVaccination($patient);
        }
        $data = array_merge($listVaccinations->toArray(), ['order_by' => $order_by, 'order' => $order]);
*/
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/patients/{patient_id}/vaccinations",
     *   summary="Add vaccination",
     *   tags={"VACCINATION"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="vaccination object",
     *         @OA\JsonContent(ref="#/components/schemas/VaccinationRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function storeOrUpdate(Request $request, $patient_id): Response
    {
        $patient = Patient::find($patient_id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        $rules = [
            'vaccination_id' => 'required|exists:vaccinations,id',
            'status' => 'nullable|in:done,refused,contraindicated,pending',
            'comment' => 'nullable|string',
            'injection_date' => 'nullable|numeric|required_if:status,done',
            'expected_date' => 'nullable|numeric',
            'lot_number' => 'nullable|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $vaccination = Vaccination::withTrashed()->find($request->vaccination_id);
        if (!$vaccination) {
            return ResponseBuilder::asError(404)->withMessage('vaccination_not_found')->build();
        }

        $status = 'updated';
        $connected_user_id = auth()->id();

        $patient_vaccination = PatientVaccination::where('patient_id', $patient_id)->where('vaccination_id',
            $vaccination->id)->first();
        if (!$patient_vaccination) {
            $status = 'created';
            $patient_vaccination = PatientVaccination::create([
                'patient_id' => $patient->id,
                'user_id' => $connected_user_id,
                'vaccination_id' => $vaccination->id,
                'status' => $request->status ?? 'pending',
                'comment' => $request->comment ?? null,
                'injection_date' => $request->injection_date ?? null,
                'expected_date' => $request->expected_date ?? null,
                'lot_number' => $request->lot_number ?? null,
                'name' => $vaccination->name ?? null,
                'description' => $vaccination->description ?? null,
                'manufacturer' => $vaccination->manufacturer ?? null,
                'threshold' => $vaccination->threshold ?? 0,
                'margin' => $vaccination->margin ?? 0,
                'age_years' => $vaccination->age_years ?? 0,
                'age_months' => $vaccination->age_months ?? 0,
                'age_days' => $vaccination->age_days ?? 0,
                'gender' => $vaccination->gender ?? 'any',
            ]);
        }

        $old_expected_date = $patient_vaccination->expected_date;

        $patient_vaccination->update(
            $request->only([
                'status', 'comment', 'injection_date',
                'lot_number', 'expected_date',
            ])
        );

        if ($patient_vaccination->status === 'pending'
            && $request->filled('expected_date')
            && $request->expected_date > now()->endOfDay()->getTimestamp()
            && (
                ($status === 'created') ||
                ($status === 'updated' && $request->expected_date !== $old_expected_date)
            )
        ) {
            ScheduleVaccinationNotificationsJob::dispatch($patient_vaccination, $vaccination, $patient);
        }

        if ($request->filled('injection_date')) {
            $injection_date = Carbon::createFromTimestamp($request->injection_date);
            $child_vaccinations = Vaccination::where('parent_id', $vaccination->id)->get();

            foreach ($child_vaccinations as $child_vaccination) {
                $expected_date = $injection_date
                    ->copy()
                    ->addYears($child_vaccination->age_years ?? 0)
                    ->subYears($vaccination->age_years ?? 0)
                    ->addMonths($child_vaccination->age_months ?? 0)
                    ->subMonths($vaccination->age_months ?? 0)
                    ->addDays($child_vaccination->age_days ?? 0)
                    ->subDays($vaccination->age_days ?? 0)
                    ->getTimestamp();

                $child_patient_vaccination = PatientVaccination::updateOrCreate(
                    [
                        'patient_id' => $patient->id,
                        'vaccination_id' => $child_vaccination->id,
                    ],
                    [
                        'user_id' => $connected_user_id,
                        'status' => 'pending',
                        'expected_date' => $expected_date,
                        'name' => $child_vaccination->name,
                        'description' => $child_vaccination->description,
                        'manufacturer' => $child_vaccination->manufacturer,
                        'threshold' => $child_vaccination->threshold ?? 0,
                        'margin' => $child_vaccination->margin ?? 0,
                        'age_years' => $child_vaccination->age_years ?? 0,
                        'age_months' => $child_vaccination->age_months ?? 0,
                        'age_days' => $child_vaccination->age_days ?? 0,
                        'gender' => $child_vaccination->gender ?? 'any',
                    ]
                );

                if ($expected_date > now()->endOfDay()->getTimestamp()) {
                    ScheduleVaccinationNotificationsJob::dispatch(
                        $child_patient_vaccination,
                        $child_vaccination,
                        $patient
                    );
                }
            }
        }


        return ResponseBuilder::asSuccess()
            ->withHttpCode(201)
            ->withMessage('patient_vaccination_' . $status . '_successfully')
            ->withData($patient_vaccination->toArray())
            ->build();
    }

    /**
     * @OA\Get(
     *   path="/api/tenant/patients/{patient_id}/vaccinations/{id}",
     *   summary="get patient vaccination record",
     *   tags={"VACCINATION"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="vaccination id"
     *     ),
     *   @OA\Parameter(
     *          name="patient_id",
     *          in="path",
     *          required=true,
     *          description="patient id"
     *      ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param   $id
     * @return Response
     */
    public function show($patient_id, $id): Response
    {
        $vaccination = Vaccination::withTrashed()->with([
            'patientVaccination' => function ($query) use ($patient_id) {
                $query->where('patient_id', $patient_id);
            }
        ])->find($id);
        if (!$vaccination) {
            return ResponseBuilder::asError(404)->withMessage('vaccination_not_found')->build();
        }

        $patient = Patient::find($patient_id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        return ResponseBuilder::asSuccess()->withData($vaccination->toArrayWithPatientVaccination($patient))->build();

    }
}
