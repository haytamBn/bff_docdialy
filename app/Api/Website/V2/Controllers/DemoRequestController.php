<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\DemoRequestMailJob;
use App\Models\Central\ObjectRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class DemoRequestController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Website",
 *     description="API Endpoints of website demo request"
 * )
 */
class DemoRequestController extends Controller
{

    /**
     *
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('recaptchaMiddleware', ['only' => ['demoProRequest']]);
    }

    /**
     * send demo pro request
     * @param Request $request
     * @return Response
     *
     * @OA\Post(
     *   path="/api/website/demo/pro",
     *   summary="send demo pro request",
     *   tags={"Website"},
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="mobile", type="string"),
     *                  @OA\Property(property="city", type="string"),
     *                  @OA\Property(property="type_object", type="string"),
     *                  @OA\Property(property="message", type="string"),
     *             )
     *         )
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     */
    public function demoProRequest(Request $request)
    {
        $rules = [
            'first_name' => 'required|min:3',
            'last_name' => 'required|min:3',
            'mobile' => 'required',
            'email' => 'required|email',
            'city' => 'required',
            'type_object' => 'required',
            'message' => 'required'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        DemoRequestMailJob::dispatch($request->all());
        return ResponseBuilder::success();
    }

    /**
     * get data used in form demo request
     * @return Response
     *
     * @OA\GET(
     *   path="/api/website/object-request-type",
     *   summary="list type object request for demo pro",
     *   tags={"Website"},
     *   @OA\Response(response=200, description="successful operation",
     *         @OA\JsonContent(type="object",
     *           @OA\Property(
     *              property="objects", type="array",
     *              @OA\Items(ref="#/components/schemas/ObjectRequest")
     *           )
     *        ),
     *   ),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     */
    public function getObjectRequestType(Request $request)
    {
        $lang = $request->header('lang', 'fr');
        $objects = ObjectRequest::all();
        $data = [];
        foreach ($objects as $object) {
            $obj['id'] = $object->id;

            if ($lang === 'ar') {
                $obj['title'] = $object->title_ar;
            } else if ($lang === 'en') {
                $obj['title'] = $object->title_en;
            } else {
                $obj['title'] = $object->title;
            }

            $data[] = $obj;
        }
        return ResponseBuilder::success(["objects" => $data]);
    }
}
