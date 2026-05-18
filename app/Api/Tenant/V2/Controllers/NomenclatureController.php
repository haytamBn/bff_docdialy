<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Nomenclature;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class NomenclatureController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Nomenclature",
 *     description="API Endpoints of Nomenclature"
 * )
 */
class NomenclatureController extends Controller
{


    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete', ['only' => ['index', 'store', 'getGlobalAppointments','getCurrentAppointments','getCurrentCountStatusAppointments']]);
        $this->middleware('permission:setting-create', ['only' => ['store']]);
        $this->middleware('permission:setting-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/bills/nomenclatures",
     *   summary="Get Nomenclature",
     *   tags={"Config", "Nomenclature"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index()
    {
        $nomenclatures=Nomenclature::all();

        $data=[];
        foreach ($nomenclatures as $nomenclature){
            $data[]=$nomenclature->toArray();
        }
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/bills/algorithm",
     *   summary="Get  alghorithm Nomenclature",
     *   tags={"Config", "Nomenclature"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function getAlgorithm()
    {
        $data=["timestamping","numeric","alphanumeric"];
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/config/bills/nomenclatures",
     *   summary="Add nomenclature",
     *   tags={"Config", "Nomenclature"},
     *
     *  @OA\RequestBody(
     *         required=true,
     *         description="Nomenclature object",
     *         @OA\JsonContent(ref="#/components/schemas/NomenclatureRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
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
            'algorithm' => 'required|in:timestamping,numeric,alphanumeric',
            'root' => 'required|string',
        ];

        if ($request->algorithm=='timestamping') {
            $rules['initial_counter'] = 'required|integer|min:1';
        }

        if ($request->algorithm=='numeric') {
            $rules['initial_counter'] = 'required|integer|min:1';
            $rules['number_of_digits'] = 'required|integer|min:1';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $nomenclatures=Nomenclature::all();
        if($nomenclatures->isEmpty()){
            $nomenclature=new Nomenclature($request->all());

        }else{
            $nomenclature=$nomenclatures->first();
            $nomenclature->update($request->all());
        }


        if ($nomenclature->save()) {
            return ResponseBuilder::success($nomenclature->toArray());
        } else {
            return ResponseBuilder::error(500);
        }
    }



    /**
     *
     * @OA\Delete(
     *   path="/api/tenant/config/bills/nomenclatures",
     *   summary="Delete nomenclature",
     *   tags={"Config", "Nomenclature"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function destroy(Request $request)
    {
        $nomenclatures=Nomenclature::all();
        if($nomenclatures->isNotEmpty()){
           foreach ($nomenclatures as $nomenclature){
               $nomenclature->delete();
           }
            return ResponseBuilder::success();

        }else{
            return ResponseBuilder::asError(404)->withMessage('nomenclature not found')->build();

        }
    }



}
