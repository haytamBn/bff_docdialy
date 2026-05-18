<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\ContactUsMailJob;
use App\Models\Central\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class ContactController extends Controller
{
    /**
     * send contact us
     * @param Request $request
     * @return Response
     *
     * @OA\Post(
     *   path="/api/website/contact-us",
     *   summary="post contact us",
     *   tags={"Website"},
     *  @OA\RequestBody(
     *          required=true,
     *          description="contact us object",
     *          @OA\JsonContent(ref="#/components/schemas/ContactRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     */
    public function store(Request $request)
    {
        $rules = [
            'first_name' => 'required|string|min:3',
            'last_name' => 'required|string|min:3',
            'email' => 'required|email',
            'mobile' => 'nullable|string',
            'message' => 'nullable|string',
            'city_id' => 'nullable|exists:cities,id',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $contact_us = new Contact();
        $contact_us->first_name = $request->first_name;
        $contact_us->last_name = $request->last_name;
        $contact_us->email = $request->email;
        $contact_us->mobile = $request->mobile ?? null;
        $contact_us->message = $request->message ?? null;
        $contact_us->city_id = $request->city_id ?? null;
        $contact_us->save();

        ContactUsMailJob::dispatch($contact_us);
        return ResponseBuilder::success();
    }
}
