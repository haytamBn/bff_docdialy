<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Vaccination;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class VaccinationController extends Controller
{
    /**
     * Create a new Controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete',
            ['only' => ['list', 'store']]);
        $this->middleware('permission:setting-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:setting-edit', ['only' => ['edit', 'update', 'updateByFamilyName']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy', 'destroyByFamilyName']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/vaccinations",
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
    public function index(Request $request): Response
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'id');
        $order = $request->query('order', 'asc');
        $connected_user = auth('api')->user();

        $vaccinations = Vaccination::query()
            ->with('user:id,first_name,last_name,gender',
                'parent:id,age_years,age_months,age_days'
            );

        if (!$connected_user->hasRole('ADMIN')) {

            if ($connected_user->isDoctor) {
                $doctor_ids = [$connected_user->id];
            } else {
                $parents_ids = $connected_user->parents->where('active', true)->pluck('id')->toArray();
                $children_ids = $connected_user->childs->where('active', true)->pluck('id')->toArray();

                $doctor_ids = array_merge($parents_ids, $children_ids);
            }
            $vaccinations->whereIn('user_id', $doctor_ids);
        }

        if ($request->filled('doctor_id')) {
            $vaccinations = $vaccinations
                ->where('user_id', $request->doctor_id);
        }

        if ($request->filled('keyword')) {
            $vaccinations = $vaccinations
                ->where('name', 'ILIKE', "%{$request->keyword}%");
        }

        $listVaccinations = $vaccinations
            ->orderBy('is_system')
            ->orderBy('age_years')
            ->orderBy('age_months')
            ->orderBy('age_days')
            ->orderBy($order_by, $order)
            ->paginate($offset, ['*'], 'page', $page);

        $grouped = $listVaccinations->getCollection()->groupBy(function ($vaccination) {
            if (!empty($vaccination->family_name)) {
                return 'family_' . $vaccination->family_name;
            }
            return 'single_' . $vaccination->id;
        });

        $grouped_data = $grouped->map(function ($items) {
            $first = $items->first();
            return [
                'family_name' => $first->family_name,
                'description' => $first->description,
                'manufacturer' => $first->manufacturer,
                'is_active' => $items->contains('is_active', true),
                'is_group' => !empty($first->family_name),
                'count' => $items->count(),
                'items' => $items->map(function ($vaccination) {
                    return $vaccination->toArrayWithDoctor();
                })->values(),
            ];
        })->values();

        $listVaccinations->setCollection($grouped_data);
        $data = array_merge($listVaccinations->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * @OA\Get(
     *   path="/api/tenant/config/vaccinations/{id}",
     *   summary="get vaccination record",
     *   tags={"VACCINATION"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="vaccination id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @return Response
     */
    public function show(int $id): Response
    {
        $vaccination = Vaccination::find($id);
        if (!$vaccination) {
            return ResponseBuilder::asError(404)->withMessage('vaccination_not_found')->build();
        }

        return ResponseBuilder::asSuccess()->withData($vaccination->toArray())->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/config/vaccinations",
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
    public function store(Request $request): Response
    {
        $rules = [
            'family_name' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('vaccinations', 'family_name')
                    ->whereNull('deleted_at'),
            ],

            'manufacturer' => 'nullable|string',
            'description' => 'required|string',

            'threshold' => 'required|integer|min:0',
            'margin' => 'required|integer|min:0',

            'vaccines' => 'nullable|array',
            'vaccines.*.name' => 'required_with:vaccines|string|max:255',
            'vaccines.*.age_years' => 'required_with:vaccines|integer|min:0',
            'vaccines.*.age_months' => 'required_with:vaccines|integer|min:0|max:11',
            'vaccines.*.age_days' => 'required_with:vaccines|integer|min:0|max:31',

            'name' => 'required_without:vaccines|string|max:255',

            'age_years' => 'required_without:vaccines|integer|min:0',
            'age_months' => 'required_without:vaccines|integer|min:0|max:11',
            'age_days' => 'required_without:vaccines|min:0|max:31',

        ];

        $connected_user = auth('api')->user();
        if (!$connected_user->isDoctor && !$connected_user->hasRole('ADMIN')) {
            $rules['doctor_id'] = 'required|string|exists:users,id';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($connected_user->hasRole('ADMIN')) {
            $doctor_id = $request->doctor_id ?? $connected_user->id;
        } elseif ($connected_user->isDoctor) {
            $doctor_id = $connected_user->id;
        } else {
            $doctor_id = $request->doctor_id;
        }

        $created_vaccines = [];

        if ($request->filled('family_name') && $request->filled('vaccines')) {
            foreach ($request->vaccines as $index => $vaccine_data) {
                $parent_id = $index > 0 ? $created_vaccines[$index - 1]->id : null;

                $created_vaccines[] = Vaccination::create([
                    'name' => $vaccine_data['name'],
                    'description' => $request->description ?? null,
                    'manufacturer' => $request->manufacturer ?? null,
                    'threshold' => $request->threshold ?? 0,
                    'margin' => $request->margin ?? 0,
                    'age_years' => $vaccine_data['age_years'] ?? 0,
                    'age_months' => $vaccine_data['age_months'] ?? 0,
                    'age_days' => $vaccine_data['age_days'] ?? 0,
                    'family_name' => $request->family_name,
                    'parent_id' => $parent_id,
                    'user_id' => $doctor_id,
                ]);
            }
        } else {
            $created_vaccines[] = Vaccination::create([
                'name' => $request->name,
                'description' => $request->description ?? null,
                'manufacturer' => $request->manufacturer ?? null,
                'threshold' => $request->threshold ?? 0,
                'margin' => $request->margin ?? 0,
                'age_years' => $request->age_years ?? 0,
                'age_months' => $request->age_months ?? 0,
                'age_days' => $request->age_days ?? 0,
                'user_id' => $doctor_id,
            ]);
        }

        return ResponseBuilder::asSuccess()
            ->withHttpCode(201)
            ->withMessage('vaccination_created_successfully')
            ->withData($created_vaccines[0]->toArray())
            ->build();
    }

    /**
     * @OA\Put(
     *   path="/api/tenant/config/vaccinations/{id}/status",
     *   summary="activate or deactivate a vaccination",
     *   tags={"VACCINATION"},
     *   @OA\Parameter(
     *       name="id",
     *       in="path",
     *       required=true,
     *       description="vaccination ID",
     *       @OA\Schema(type="string")
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Vaccination object",
     *         @OA\JsonContent(ref="#/components/schemas/VaccinationRequest")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     *
     * @param  Request  $request
     * @param  string  $id
     * @return Response
     */
    public function changeStatus(Request $request, string $id): Response
    {
        $vaccination = Vaccination::find($id);
        if (!$vaccination) {
            return ResponseBuilder::asError(404)
                ->withMessage('vaccination_not_found')
                ->build();
        }

        $rules = [
            'is_active' => 'required|boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($vaccination->is_active === $request->is_active) {
            return ResponseBuilder::asSuccess(200)
                ->withMessage($request->is_active ? 'vaccination_already_active' : 'vaccination_already_inactive')
                ->withData($vaccination->toArray())
                ->build();
        }
        $vaccination->is_active = $request->is_active;
        $vaccination->save();

        return ResponseBuilder::asSuccess()
            ->withMessage($request->is_active ? 'vaccination_activated_successfully.' : 'vaccination_deactivated_successfully')
            ->withData($vaccination->toArray())
            ->build();
    }

    public function changeStatusByFamilyName(Request $request): Response
    {
        $rules = [
            'is_active' => 'required|boolean',
            'family_name' => 'required|string|exists:vaccinations,family_name',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $updatedCount = Vaccination::query()
            ->where('family_name', $request->family_name)
            ->update(['is_active' => $request->is_active]);


        return ResponseBuilder::asSuccess()
            ->withMessage($request->is_active ? 'vaccination_activated_successfully.' : 'vaccination_deactivated_successfully')
            ->withData(['updated_count' => $updatedCount])
            ->build();
    }


    /**
     * @OA\Put(
     *   path="/api/tenant/config/vaccinations/{id}",
     *   summary="Update a vaccination",
     *   tags={"VACCINATION"},
     *   @OA\Parameter(
     *       name="id",
     *       in="path",
     *       required=true,
     *       description="vaccination ID",
     *       @OA\Schema(type="string")
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Vaccination object",
     *         @OA\JsonContent(ref="#/components/schemas/VaccinationRequest")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     *
     * @param  Request  $request
     * @param  string  $id
     * @return Response
     */
    public function update(Request $request, string $id): Response
    {
        $vaccination = Vaccination::find($id);
        if (!$vaccination) {
            return ResponseBuilder::asError(404)
                ->withMessage('vaccination_not_found')
                ->build();
        }

        $rules = [
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'manufacturer' => 'nullable|string',

            'threshold' => 'nullable|integer|min:0',
            'margin' => 'nullable|integer|min:0',

            'age_years' => 'nullable|integer|min:0',
            'age_months' => 'nullable|integer|min:0|max:11',
            'age_days' => 'nullable|integer|min:0|max:31',

            'is_active' => 'nullable|boolean',
        ];

        $connected_user = auth('api')->user();
        if (!$connected_user->isDoctor && !$connected_user->hasRole('ADMIN')) {
            $rules['doctor_id'] = 'required|string|exists:users,id';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if (!$connected_user->hasRole('ADMIN') &&
            !($connected_user->isDoctor && $vaccination->doctor_id === $connected_user->id)) {
            return ResponseBuilder::asError(403)
                ->withMessage('cannot_update_others_vaccination')
                ->build();
        }

        if ($vaccination->is_system) {
            $vaccination->update(
                $request->only([
                    'manufacturer',
                    'threshold', 'margin',
                    'age_years', 'age_months', 'age_days',
                    'is_active',
                ])
            );
        } else {
            $vaccination->update(
                $request->only([
                    'name', 'manufacturer', 'description',
                    'threshold', 'margin',
                    'age_years', 'age_months', 'age_days',
                    'is_active',
                ])
            );
        }


        return ResponseBuilder::asSuccess()
            ->withMessage('vaccination_updated_successfully')
            ->withData($vaccination->toArray())
            ->build();
    }

    /**
     * @OA\Put(
     *   path="/api/tenant/config/vaccinations",
     *   summary="Update a vaccination by family name",
     *   tags={"VACCINATION"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Vaccination object",
     *         @OA\JsonContent(ref="#/components/schemas/VaccinationRequest")
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     * )
     *
     * @param  Request  $request
     * @param  string  $id
     * @return Response
     */
    public function updateByFamilyName(Request $request): Response
    {
        $rules = [
            'family_name' => 'required|string|exists:vaccinations,family_name',

            'manufacturer' => 'nullable|string',
            'description' => 'nullable|string',

            'threshold' => 'nullable|integer|min:0',
            'margin' => 'nullable|integer|min:0',

            'vaccines' => 'required|array',
            'vaccines.*.id' => 'nullable|exists:vaccinations,id',
            'vaccines.*.name' => 'required|string|max:255',
            'vaccines.*.age_years' => 'required|integer|min:0',
            'vaccines.*.age_months' => 'required|integer|min:0|max:11',
            'vaccines.*.age_days' => 'required|integer|min:0|max:31',
        ];

        $connected_user = auth('api')->user();
        if (!$connected_user->isDoctor && !$connected_user->hasRole('ADMIN')) {
            $rules['doctor_id'] = 'required|string|exists:users,id';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($connected_user->hasRole('ADMIN')) {
            $doctor_id = $request->doctor_id ?? $connected_user->id;
        } elseif ($connected_user->isDoctor) {
            $doctor_id = $connected_user->id;
        } else {
            $doctor_id = $request->doctor_id;
        }
        try {
            DB::transaction(function () use (
                $request,
                $doctor_id,
                $connected_user,
                &$updated_vaccines
            ) {

                $existing_ids = Vaccination::where('family_name', $request->family_name)
                    ->where('user_id', $doctor_id)
                    ->pluck('id')
                    ->toArray();

                $payload_ids = collect($request->vaccines)
                    ->pluck('id')
                    ->filter()
                    ->toArray();

                $ids_to_delete = array_diff($existing_ids, $payload_ids);

                if (!empty($ids_to_delete)) {
                    Vaccination::whereIn('id', $ids_to_delete)
                        ->where('family_name', $request->family_name)
                        ->where('user_id', $doctor_id)
                        ->delete();
                }

                foreach ($request->vaccines as $vaccine_data) {
                    if (!empty($vaccine_data['id'])) {
                        $vaccine = Vaccination::find($vaccine_data['id']);
                        if (!$vaccine) {
                            continue;
                        }
                    } else {
                        $vaccine = new Vaccination();
                        $vaccine->family_name = $request->family_name;
                        $vaccine->user_id = $doctor_id;
                    }

                    if (
                        !($connected_user->isDoctor && $vaccine->user_id === $connected_user->id) &&
                        !$connected_user->hasRole('ADMIN')
                    ) {
                        throw new Exception('cannot_update_others_vaccination', 403);
                    }

                    $baseData = [
                        'manufacturer' => $request->manufacturer ?? $vaccine->manufacturer,
                        'threshold' => $request->threshold ?? $vaccine->threshold,
                        'margin' => $request->margin ?? $vaccine->margin,
                        'age_years' => $vaccine_data['age_years'],
                        'age_months' => $vaccine_data['age_months'],
                        'age_days' => $vaccine_data['age_days'],
                    ];

                    if ($vaccine->is_system) {
                        $vaccine->fill($baseData);
                    } else {
                        $vaccine->fill(array_merge($baseData, [
                            'name' => $vaccine_data['name'],
                            'description' => $request->description,
                        ]));
                    }

                    $vaccine->save();
                    $updated_vaccines[] = $vaccine;
                }

                foreach ($updated_vaccines as $i => $vaccine) {
                    $vaccine->parent_id = $i > 0 ? $updated_vaccines[$i - 1]->id : null;
                    $vaccine->save();
                }
            });

            return ResponseBuilder::asSuccess()
                ->withMessage('vaccination_updated_successfully')
                ->withData($updated_vaccines[0]->toArray())
                ->build();
        } catch (Exception $e) {

            if ((int) $e->getCode() === 403) {
                return ResponseBuilder::asError(403)
                    ->withMessage($e->getMessage())
                    ->build();
            }

            return ResponseBuilder::asError(500)
                ->withMessage('vaccination_update_failed')
                ->withDebugData([
                    'error' => $e->getMessage(),
                ])
                ->build();
        }
    }

    /**
     * @OA\Delete(
     *   path="/api/tenant/config/vaccinations/{id}",
     *   summary="delete vaccination",
     *   tags={"VACCINATION"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="vaccination id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @return Response
     */
    public function destroy(int $id): Response
    {
        $vaccination = Vaccination::find($id);
        if (!$vaccination) {
            return ResponseBuilder::asError(404)->withMessage('vaccination_not_found')->build();
        }

        if ($vaccination->is_system) {
            return ResponseBuilder::asError(403)
                ->withMessage('cannot_delete_vaccination_system')
                ->build();
        }
        $connected_user = auth('api')->user();

        if (!$connected_user->hasRole('ADMIN') &&
            !($connected_user->isDoctor && $vaccination->doctor_id === $connected_user->id)) {
            return ResponseBuilder::asError(403)
                ->withMessage('cannot_delete_others_vaccination')
                ->build();
        }

        $vaccination->delete();
        return ResponseBuilder::success(['message' => 'vaccination_deleted_successfully']);
    }

    /**
     * @OA\Delete(
     *   path="/api/tenant/config/vaccinations}",
     *   summary="delete vaccination",
     *   tags={"VACCINATION"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @return Response
     */
    public function destroyByFamilyName(Request $request): Response
    {
        $rules = [
            'family_name' => 'required|string|exists:vaccinations,family_name',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $vaccinations = Vaccination::where('family_name', $request->family_name)->get();
        if ($vaccinations->isEmpty()) {
            return ResponseBuilder::asError(404)->withMessage('vaccination_not_found')->build();
        }

        $connected_user = auth('api')->user();
        $deletedCount = 0;

        foreach ($vaccinations as $vaccination) {
            // Skip system vaccines
            if ($vaccination->is_system) {
                continue;
            }

            // Permission check
            if (!$connected_user->hasRole('ADMIN') &&
                !($connected_user->isDoctor && $vaccination->doctor_id === $connected_user->id)) {
                continue;
            }

            $vaccination->delete();
            $deletedCount++;
        }

        if ($deletedCount === 0) {
            return ResponseBuilder::asError(403)
                ->withMessage('no_vaccinations_deleted_due_to_permissions_or_system')
                ->build();
        }
        return ResponseBuilder::asSuccess()
            ->withMessage('vaccinations_deleted_successfully')
            ->withData(['deleted_count' => $deletedCount])
            ->build();
    }
}
