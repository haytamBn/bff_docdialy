<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\City;
use App\Models\Central\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CityController extends Controller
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
     *   path="/api/backoffice/city",
     *   summary="Add City",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="City object",
     *         @OA\JsonContent(ref="#/components/schemas/CityRequest")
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
            'name' => 'required|string|unique:cities,name,NULL,id,deleted_at,NULL',
            'country_id' => 'required|integer|exists:countries,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $country = Country::find($request->country_id);
        if (!$country->active) return ResponseBuilder::asError(422)->withMessage('The selected Country isn\'t active')->build();

        $city = new City($request->all());

        $city->save();

        return ResponseBuilder::success($this->toArray($city));
    }

    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/city/{id}",
     *   summary="Update City",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="City id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="City object",
     *         @OA\JsonContent(ref="#/components/schemas/CityRequest")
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
        $city = City::find($id);
        if (!$city) return ResponseBuilder::asError(404)->withMessage('City not found')->build();

        $request['name'] = $request->name ? strtolower($request->name) : null;

        $rules = [
            'name' => 'required|string|unique:cities,name,' . $id,
            'country_id' => 'integer|exists:countries,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if (isset($request->country_id)) {
            $country = Country::find($request->country_id);
            if (!$country->active) return ResponseBuilder::asError(422)->withMessage('The selected Country isn\'t active');
        }

        $city->update($request->all());

        return ResponseBuilder::success($this->toArray($city));
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/city/{id}",
     *   summary="Delete City",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="City id"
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
    public function destroy(Request $request, $id)
    {
        $city = City::find($id);
        if (!$city) return ResponseBuilder::asError(404)->withMessage('city_not_found')->build();

        $city_is_used = Cabinet::firstWhere('city_id', $city->id);
        if ($city_is_used) return ResponseBuilder::asError(403)->withMessage('city_already_used')->build();

        $city->delete();
        return ResponseBuilder::success();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/city",
     *   summary="Get a list of all cities",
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
        $cities = City::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $cities = $cities->where(
                DB::raw("CONCAT(name)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('country_id')) {
            $cities = $cities->where(
                'country_id',
                $request->country_id
            );
        }

        $cities = $cities->paginate($offset);
        $data = array_merge($cities->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/city/{id}",
     *   summary="Get city with id",
     *   tags={"BACKOFFICE"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="City id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function show($id)
    {
        $city = City::find($id);
        if (!$city) return ResponseBuilder::asError(404)->withMessage('City not found')->build();

        return ResponseBuilder::success($this->toArray($city));
    }

    /**
     * Transform the resource into an array.
     *
     * @param City $city
     * @return array
     */
    public function toArray(City $city)
    {
        return [
            'id' => $city->id,
            'name' => $city->name,
            'country_id' => $city->country_id
        ];
    }
}
