<?php

namespace App\Api\Tenant\V2\Controllers;

use App\FollowUp;
use App\Http\Controllers\Controller;
use App\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class FollowUpController extends Controller
{
    /**
     * Create a new Controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:patient-list', ['only' => ['index']]);
        $this->middleware('permission:patient-create', ['only' => ['store']]);
        $this->middleware('permission:patient-edit', ['only' => ['update']]);
        $this->middleware('permission:patient-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/followup/{id}",
     *   summary="list followup",
     *   tags={"FollowUp"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index($id,Request $request)
    {
        $patient = Patient::find($id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }

        $followUps = FollowUp::orderBy('entry_date', 'desc')->where([
                ['patient_id', $patient->id],
            ]);

        $followUpsImc = clone $followUps;
        $imcs = $this->getIMC($followUpsImc);
        $data = [];
        $data['imc'] = [];
        foreach ($followUps->get() as $followUp) {
            $data[$followUp->followUpData->name][] = $this->toArray($followUp);
        }
        foreach ($imcs as $imc) {
            $data['imc'][] = $imc;
        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    public function getIMC($followUpsImc)
    {
        $followUpsImc = $followUpsImc->whereNotNull('entry_date')->whereHas('followUpData', function ($query) {
                    return $query->whereIn(DB::raw('lower(name)'), ["taille", "poids"]);
                })->orderBy('entry_date', 'asc')->get();

        $result = [];
        foreach ($followUpsImc as $key => $followUpImc){
            $imc = 0;
            if (strtolower(trim($followUpImc->followUpData->name)) == 'poids'){
                $taille_folloup = FollowUp::whereHas('followUpData', function ($query) {
                        return $query->where(DB::raw('lower(name)'), 'taille');
                    })->where('patient_id', $followUpImc->patient_id)
                    ->where(function ($query) use ($followUpImc) {
                        $query->where('entry_date', $followUpImc->entry_date)
                            ->orWhere('entry_date', '<', $followUpImc->entry_date);
                    })->orderBy('entry_date', 'desc')->first();
                $taille = $taille_folloup->value ?? 0;
                $weight = $followUpImc->value ?? 0;
                if ($taille != 0){
                    $imc = $weight/($taille*$taille*0.0001);
                }

            } else {
                $weight_folloup = FollowUp::whereHas('followUpData', function ($query) {
                    return $query->where(DB::raw('lower(name)'), 'poids');
                })->where('patient_id', $followUpImc->patient_id)
                    ->where(function ($query) use ($followUpImc) {
                        $query->where('entry_date', $followUpImc->entry_date)
                            ->orWhere('entry_date', '<', $followUpImc->entry_date);
                    })->orderBy('entry_date', 'desc')->first();

                $weight = $weight_folloup->value ?? 0;
                $taille = $followUpImc->value ?? 0;
                if ($taille != 0){
                    $imc = $weight/($taille*$taille*0.0001);
                }
            }
            $result[] = ['id' => $key, 'unity' => 'kg/m²', 'value' => number_format((float)$imc, 2, '.', ''), 'created_at' => $followUpImc->created_at->toDateString(), 'updated_at' => $followUpImc->updated_at->toDateString(), 'entry_date' => $followUpImc->entry_date];
        }
        return collect($result)->unique('entry_date');
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/followup",
     *   summary="Add FollowUp",
     *   tags={"FollowUp"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="FollowUp object",
     *         @OA\JsonContent(ref="#/components/schemas/FollowUpRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return Response
     */
    public function store(Request $request): Response
    {
        $rules = [
            'value' => 'required|string',
            'follow_up_data_id' => 'required|integer|exists:follow_up_data,id',
            'patient_id' => 'required',
            'entry_date' => 'numeric',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) return ResponseBuilder::error(422, [], $v->errors()->messages());


        $followUp = new FollowUp($request->all());

        if ($followUp->save()) {
            $data = FollowUp::find($followUp->id);
            return ResponseBuilder::success($this->toArray($data));
        }
        return ResponseBuilder::error(422, [], $v->errors()->messages());

    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/followup/{id}",
     *   summary="Update FollowUp",
     *   tags={"FollowUp"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="FollowUp id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="FollowUp object",
     *         @OA\JsonContent(ref="#/components/schemas/FollowUpRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function update(Request $request, $id): Response
    {
        $followUp = FollowUp::find($id);
        if (!$followUp) return ResponseBuilder::asError(404)->withMessage('FollowUp not found')->build();

        $rules = [
            'value' => 'string',
            'follow_up_data_id' => 'integer',
            'entry_date' => 'numeric',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) return ResponseBuilder::error(422, [], $v->errors()->messages());

        $followUp->update($request->all());
        if($followUp->save()){
            return ResponseBuilder::success($this->toArray($followUp));

        }
        return ResponseBuilder::asError(404)->withMessage('FollowUp not found')->build();

    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenant/followup/{id}",
     *   summary="Delete an FollowUp",
     *   tags={"FollowUp"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="FollowUp id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function delete($id)
    {
        $followUp = FollowUp::find($id);
        if (!$followUp) return ResponseBuilder::asError(404)->withMessage('FollowUp not found')->build();

        $followUp->delete();

        return ResponseBuilder::success();
    }

    /**
     * Transform the resource into an array.
     *
     * @param FollowUp $followUp
     * @return array
     */
    public function toArray(FollowUp $followUp)
    {
        return [
            'id' => $followUp->id,
            'value' => $followUp->value,
            'patient' => $followUp->patient ?? null,
            'followUpData' => $followUp->followUpData ?? null,
            'entry_date' => $followUp->entry_date,
            'created_at' => $followUp->created_at->toISOString() ?? null,
            'updated_at' => $followUp->updated_at->toISOString() ?? null,
        ];
    }
}
