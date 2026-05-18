<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Vote;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class VoteController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Vote a doctor",
 *     description="API Endpoints of VoteController"
 * )
 */
class VoteController extends Controller
{




    /**
     *
     * @OA\Post(
     *   path="/api/webiste/votes",
     *   summary="Add vote",
     *   tags={"Website"},
     *
     *  @OA\RequestBody(
     *         required=true,
     *         description="Vote object",
     *         @OA\JsonContent(ref="#/components/schemas/VoteRequest")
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
        $patient = Auth::user();
        $rules = [
            'central_doctor_id' => 'required|exists:central_doctors,id',
            'vote' => 'required|integer|in:1,2,3,4,5',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $request['central_patient_id'] = $patient->id;


        $vote=Vote::where([
            ['central_doctor_id' , request('central_doctor_id')],
            ['central_patient_id' , $patient->id]
        ])->firstOr(function() use($request) {
            return Vote::create($request->all());
        });

        if($request->has('comments')){
            $vote->comments = $request->comments;
        }

        if ($vote->save()) {
            $data=$vote->toArray();
            $data=Arr::except($data,['patient']);
            return ResponseBuilder::success($data);
        } else {
            return ResponseBuilder::error(500);
        }
    }


}
