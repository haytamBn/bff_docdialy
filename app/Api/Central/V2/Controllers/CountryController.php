<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CountryController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:repositories-list|repositories-create|repositories-edit|repositories-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:repositories-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:repositories-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:repositories-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/country",
     *   summary="Add Country",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Country object",
     *         @OA\JsonContent(ref="#/components/schemas/CountryRequest")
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
        $request['name'] = $request->name ? strtolower($request->name) : null;

        $rules = [
            'name' => 'required|string|unique:countries,name,NULL,id,deleted_at,NULL',
            'label' => 'string',
            'language' => 'required|string',
            'code' => 'required|string',
            'currency' => 'required|string',
            'active' => 'boolean'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $country = new Country($request->all());
        $country->active = isset($request->active) ? $request->active : true;

        $country->save();

        return ResponseBuilder::success($this->toArray($country));
    }

    /**
     * Transform the resource into an array.
     *
     * @param Country $country
     * @return array
     */
    public function toArray(Country $country)
    {
        return [
            'id' => $country->id,
            'label' => $country->label,
            'name' => $country->name,
            'language' => $country->language,
            'code' => $country->code,
            'currency' => $country->currency,
            'active' => $country->active
        ];
    }

    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/country/{id}",
     *   summary="Modify Country",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Country id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Country object",
     *         @OA\JsonContent(ref="#/components/schemas/CountryRequest")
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
        $country = Country::find($id);
        if (!$country) return ResponseBuilder::asError(404)->withMessage('Country not found')->build();

        $request['name'] = $request->name ? strtolower($request->name) : null;

        $rules = [
            'label' => 'string',
            'name' => 'string',
            'language' => 'string',
            'code' => 'string',
            'currency' => 'string',
            'active' => 'boolean'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $country->update($request->all());

        return ResponseBuilder::success($this->toArray($country));
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/country/{id}",
     *   summary="Delete Country",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Country id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function destroy($id)
    {
        $country = Country::find($id);
        if (!$country) return ResponseBuilder::asError(404)->withMessage('country_not_found')->build();

        $country_is_used = $country->cities;
        if (count($country_is_used) > 0) return ResponseBuilder::asError(403)->withMessage('country_already_used')->build();

        $country->delete();
        return ResponseBuilder::success();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/country",
     *   summary="Get a list of all countries",
     *   tags={"BACKOFFICE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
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
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'desc');
        $countries = Country::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $countries = $countries->where(
                DB::raw("CONCAT(name)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $countries = $countries->paginate($offset);
        $data = array_merge($countries->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/country/{id}",
     *   summary="Get countries by id",
     *   tags={"BACKOFFICE"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Country id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function show($id)
    {
        $country = Country::find($id);
        if (!$country) return ResponseBuilder::asError(404)->withMessage('Country not found')->build();

        return ResponseBuilder::success($this->toArray($country));
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/country/{id}/cities",
     *   summary="Get a list of all cities of a certain country",
     *   tags={"BACKOFFICE"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Country id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function listCities(Request $request, $id)
    {
        $country = Country::find($id);
        if (!$country) return ResponseBuilder::asError(404)->withMessage('Country not found')->build();

        $cities = $country->cities();

        if ($request->has('keyword') && $request->filled('keyword')) {
            $cities = $cities->where('name', 'ILIKE', "%" . $request->keyword . "%");
        }

        $cities = $cities->get()->map(function ($item, $key) {
            return $item->asArray();
        });

        return ResponseBuilder::success($cities);
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/country/{id}/activate",
     *   summary="Activate/Desactivate a country",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Country id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="Country object",
     *         required=true,
     *         @OA\Property(property="active", type="boolean")
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function activate(Request $request, $id)
    {
        $country = Country::find($id);
        if (!$country) return ResponseBuilder::asError(404)->withMessage('Country not found')->build();

        if (!isset($request->active) or (!is_bool($request->active) and !is_int($request->active))) {
            return ResponseBuilder::asError(422)->withMessage('Active param isn\'t provided or isn\'t boolean')->build();
        }

        if ($country->active != $request->active) {
            $country->active = $request->active;
            $country->save();
        }
        return ResponseBuilder::success($this->toArray($country));
    }
}
