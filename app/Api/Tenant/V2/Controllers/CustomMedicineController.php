<?php

namespace App\Api\Tenant\V2\Controllers;

use App\CustomMedecine;
use App\Http\Controllers\Controller;
use App\LastDosage;
use App\Models\Central\Medicine;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CustomMedicineController extends Controller
{

    /**
     * Create a new MedicineController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:consultation-list|consultation-create|consultation-edit|consultation-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:consultation-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:consultation-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:consultation-delete', ['only' => ['destroy']]);
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($medicine)
    {
        return [
            'id' => $medicine->id,
            'name' => $medicine->name,
            'dosage' => $medicine->dosage ?: null,
            'dci' => $medicine->dci ?: null,
            'pg' => $medicine->pg ?: null,
            'unit' => $medicine->unit ?: null,
        ];
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toLastDosageArray($last_dosage)
    {
        return [
            'id' => $last_dosage->id,
            'value' => $last_dosage->value,
            'source_type' => $last_dosage->source_type,
            'source' => $last_dosage->source ?: null,
            'medicine_id' => $last_dosage->medicine_id ?: null,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/custom/medicines",
     *   tags={"CUSTOM_MEDICINE"},
     *   summary="Get Custom Medicines",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'asc');
        $page = $request->query('page', 1);
        $customMedicines = CustomMedecine::orderBy($order_by, $order);
        $medicines = Medicine::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $customMedicines = $customMedicines->where(DB::raw("CONCAT(name, ' ', dci, ' ', dosage)"),
                'ILIKE',
                "%".$request->keyword . "%");

            $medicines = $medicines->where(DB::raw("CONCAT(name, ' ', dci, ' ', dosage)"),
                'ILIKE',
                "%".$request->keyword . "%");
        }

        $custom_medicines = $customMedicines->paginate($offset, ['*'], 'page', $page);
        $medicines = $medicines->paginate($offset, ['*'], 'page', $page);

        $medicineIds = array_merge(
            $medicines->pluck('id')->toArray(),
            $custom_medicines->pluck('id')->toArray()
        );

        $lastDosages = LastDosage::whereIn('medicine_id', $medicineIds)
            ->whereIn('source_type', ['medicine'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->keyBy(function ($item) {
                return $item->medicine_id . '-' . $item->source;
            });

        $listCustomMedicines = [];
        $listMedicines = [];

        foreach($medicines as $key => $medicine) {
            $listMedicines[$key] = $this->toArray($medicine);
            $listMedicines[$key]['id_order']  = $medicine['id']."-central";
            $listMedicines[$key]['source']  = 'central';
            $lastDosageKey = $listMedicines[$key]['id'] . '-central';
            $listMedicines[$key]['last_dosage'] = $lastDosages[$lastDosageKey]->value ?? null;
        }
        foreach ($custom_medicines as $key => $custom_medicine){
            $listCustomMedicines[$key] = $this->toArray($custom_medicine);
            $listCustomMedicines[$key]['id_order']  = $custom_medicine['id']."-tenant";
            $listCustomMedicines[$key]['source']  = 'tenant';
            $lastDosageKey = $listCustomMedicines[$key]['id'] . '-tenant';
            $listCustomMedicines[$key]['last_dosage']  = $lastDosages[$lastDosageKey]->value ?? null;
        }

        $listMedicines = array_merge($listCustomMedicines, $listMedicines);
        $data = $this->arrayToPaginate($listMedicines, $medicines, $custom_medicines, $order_by, $order, $offset);
        return ResponseBuilder::asSuccess()->withData(SupportCollection::make($data))->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/custom/medicines",
     *   summary="Add Custom Medicine",
     *   tags={"CUSTOM_MEDICINE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Custom Medicine object",
     *         @OA\JsonContent(ref="#/components/schemas/CustomMedicineRequest")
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
    public function store(Request $request)
    {
        $rules = [
            'name' => 'required|string',
            'dosage' => 'string',
            'dci' => 'string',
            'pg' => 'string',
            'unit' => 'string',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $customMedicine = CustomMedecine::where([
            ['name', $request->name],
            ['dci', $request->dci],
            ['dosage', $request->dosage],
            ['pg', $request->pg],
        ])->first();

        if ($customMedicine) {
            return ResponseBuilder::asError(422)->withMessage('row already exists')->build();
        }
        $customMedicine = new CustomMedecine($request->all());

        $customMedicine->save();

        return ResponseBuilder::success($this->toArray($customMedicine));
    }


    /**
     * @OA\Schema(
     *     schema="UpdateCustomMedicineRequest",
     *     type="object",
     *     title="update custom medicine Request",
     *     required={"name"},
     *     properties={
     *         @OA\Property(property="name", type="string")
     *     }
     * )
     * @OA\Patch(
     *   path="/api/tenant/custom/medicines/{id}",
     *   summary="Update custom Medicine",
     *   tags={"CUSTOM_MEDICINE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="custom Medicine id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update medicine object",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateCustomMedicineRequest")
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
    public function update(Request $request, $id)
    {
        $customMedicine = CustomMedecine::find($id);
        if (!$customMedicine) return ResponseBuilder::asError(404)->withMessage('Medicine not found')->build();

        $rules = [
            'name' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newMedicine = CustomMedecine::where([
            ['name', $request->name],
            ['dci', $customMedicine->dci],
            ['dosage', $customMedicine->dosage],
            ['pg', $customMedicine->pg],
        ])->first();

        if ($newMedicine) {
            return ResponseBuilder::asError(422)->withMessage('row already exists')->build();
        }
        $customMedicine->name = $request->name;
        $customMedicine->save();

        return ResponseBuilder::success($this->toArray($customMedicine));
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/dosage",
     *   summary="Add last dosage",
     *   tags={"CUSTOM_MEDICINE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Last Dosage object",
     *         @OA\JsonContent(ref="#/components/schemas/LastDosageRequest")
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
    public function storeDosage(Request $request)
    {
        $rules = [
            'value' => 'required|string',
            'source' => 'required|string',
            'source_type' => 'in:medicine,parapharmacy',
            'medicine_id' => 'required|numeric',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $last_dosage = LastDosage::where([
            ['medicine_id', $request->medicine_id],
            ['source', $request->source],
            ['source_type', $request->source_type],
        ])->first();

        if ($last_dosage) {
            $last_dosage->value = $request->value;
        } else {
            $last_dosage = new LastDosage($request->all());
        }
        $last_dosage->save();

        return ResponseBuilder::success($this->toLastDosageArray($last_dosage));
    }

    /**
    * @OA\Delete(
    *   path="/api/tenant/custom/medicines/{id}",
    *   summary="Delete a custom medicine",
    *   tags={"CUSTOM_MEDICINE"},
    *   @OA\Parameter(
    *       name="id",
    *       in="path",
    *       required=true,
    *       description="Custom medicine ID to delete"
    *   ),
    *   @OA\Response(response=200, description="Medicine deleted successfully"),
    *   @OA\Response(response=404, description="Medicine not found"),
    *   @OA\Response(response=401, description="Unauthenticated"),
    *   @OA\Response(response=403, description="Forbidden"),
    *   security={{"bearerAuth":{}}}
    * )
    */
    public function destroy($id)
    {
        $customMedicine = CustomMedecine::find($id);

        if (!$customMedicine) {
            return ResponseBuilder::asError(404)->withMessage('Medicine not found')->build();
        }

        if ($customMedicine->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('Medicine deleted successfully')->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('An error happened while deleting Medicine')->build();
        }
    }
}
