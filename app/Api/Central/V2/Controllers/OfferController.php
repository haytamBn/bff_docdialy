<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Offer;
use App\Models\Central\OfferPrice;
use App\Models\Central\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class OfferController extends Controller
{

    /**
     * Create a new MedicineController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:subscriptions-list|subscriptions-create|subscriptions-edit|subscriptions-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:subscriptions-create', ['only' => ['create', 'store','import','export']]);
        $this->middleware('permission:subscriptions-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:subscriptions-delete', ['only' => ['destroy']]);
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Offer $offer)
    {
        $prices=[];
        foreach ($offer->prices as $price){
            $prices[]=[
                'id' => $price->id,
                'duration' => $price->duration,
                'price' => $price->price,
            ];
        }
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
            'active' => $offer->active
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/offers",
     *   tags={"BACKOFFICE"},
     *   summary="Get active offers",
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
        $offers = Offer::where('active',1)->where('customized',0)
            ->orderBy('created_at', 'asc')
            ->get();
        $data = [];
        foreach ($offers as $offer) {
            $data[] = $this->toArray($offer);
        }
        return ResponseBuilder::success($data);

    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/offers/all",
     *   tags={"BACKOFFICE"},
     *   summary="Get all offers",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getAll(Request $request)
    {
        $offers = Offer::orderBy('created_at', 'asc')
            ->get();
        $data = [];
        foreach ($offers as $offer) {
            $data[] = $this->toArray($offer);
        }
        return ResponseBuilder::success($data);

    }




    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/offers",
     *   summary="Add offer",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="offer object",
     *         @OA\JsonContent(ref="#/components/schemas/OfferRequest")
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
    public function store(Request $request) {
        $rules = [
            'name' => 'required|string',
            'prices' => 'present|array',
            'prices.*.price' => 'required|numeric|min:0',
            'prices.*.duration' => 'required|numeric|min:1',
            'nbr_patients' => 'required|numeric|min:1',
            'nbr_minutes_teleconsultation' => 'required|numeric|min:0',
            'nbr_users' => 'required|numeric|min:0',
            'nbr_sms' => 'numeric|min:0',
            'storage_size' => 'required|numeric|min:0',
            'customized' => 'boolean',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $offer = new Offer($request->all());



        if($offer->save()){
            $prices=$request->prices;
            foreach ($prices as $price){
                OfferPrice::create([
                    'offer_id' => $offer->id,
                    'price' => $price['price'],
                    'duration' => $price['duration']
                    ]);
            }
        }

        return ResponseBuilder::success($this->toArray($offer));
    }


    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/offers/{id}",
     *   summary="Update Offer",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="offer id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update offer object",
     *         @OA\JsonContent(ref="#/components/schemas/OfferRequest")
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
        $rules = [
            'name' => 'string',
            'nbr_patients' => 'numeric|min:1',
            'nbr_minutes_teleconsultation' => 'numeric|min:0',
            'nbr_users' => 'numeric|min:0',
            'nbr_sms' => 'numeric|min:0',
            'storage_size' => 'numeric|min:0',
            'customized' => 'boolean',
        ];


        if($request->has('prices')){
            $rules = [
                'name' => 'string',
                'prices' => 'present|array',
                'prices.*.price' => 'required|numeric|min:0',
                'prices.*.duration' => 'required|numeric|min:1',
                'nbr_patients' => 'numeric|min:1',
                'nbr_minutes_teleconsultation' => 'numeric|min:0',
                'nbr_users' => 'numeric|min:0',
                'nbr_sms' => 'numeric|min:0',
                'storage_size' => 'numeric|min:0',
                'customized' => 'boolean',
            ];
        }


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $offer = Offer::find($id);
        if(!$offer) return ResponseBuilder::asError(404)->withMessage('offer not found')->build();

        $offer->update($request->all());
        $offer->save();

        if($request->has('prices')){
            $offerPrices=OfferPrice::where('offer_id',$offer->id)->delete();
            $prices=$request->prices;
            foreach ($prices as $price){
                OfferPrice::create([
                    'offer_id' => $offer->id,
                    'price' => $price['price'],
                    'duration' => $price['duration']
                ]);
            }
        }
        return ResponseBuilder::success($this->toArray($offer));
    }



    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/offers/{id}/activate",
     *   summary="Activate/Desactivate an offer",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="offer id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function activate(Request $request, $id) {
        $offer = Offer::find($id);
        if(!$offer) return ResponseBuilder::asError(404)->withMessage('offer not found')->build();

        if ($offer->active) {
            $offer->toggleActivate(false);
            return ResponseBuilder::asSuccess(200)->withMessage('offer has been deactivated successfully')->build();
        } else {
            $offer->toggleActivate(true);
            return ResponseBuilder::asSuccess(200)->withMessage('offer has been activated successfully')->build();
        }

    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/offers/{id}",
     *   summary="Delete an offer",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="offer id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function delete($id) {
        $offer = Offer::find($id);
        if(!$offer) return ResponseBuilder::asError(404)->withMessage('Offer not found')->build();

        if(Subscription::where('offer_id', $offer->id)->exists()) {
            return ResponseBuilder::asError(403)->withMessage('offer_currently_in_use')->build();
        }

        $offer->delete();

        return ResponseBuilder::success();
    }
}

