<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use OpenApi\Annotations as OA;
use Symfony\Component\HttpFoundation\Response;

class VoteController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('mobile.guard');
    }

    /**
     * @OA\Get (
     *   path="/api/mobile/profile/votes",
     *   summary="get profile votes",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getCentralPatientVotes(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $offset = $request->query('offset', 5);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'updated_at');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $user_id = auth('mobile-api')->id();
        $votes = Vote::query()
            ->with([
                'doctor.specialities',
            ])
            ->whereHas('doctor')
            ->where('central_patient_id', $user_id)
            ->orderBy($order_by, $order);


        $list_votes = [];
        $votes = $votes->paginate($offset, ['*'], 'page', $page);
        foreach ($votes as $key => $vote) {
            $list_votes[$key] = $vote->profileMobileToArray($lang);
        }
        return response()->json($list_votes);
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/votes",
     *   summary="store a vote",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user_id = auth('mobile-api')->id();
        $rules = [
            'central_doctor_id' => 'required|exists:central_doctors,id',
            'vote' => 'required|integer|in:1,2,3,4,5',
            'comments' => 'nullable|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $request['central_patient_id'] = $user_id;

        $vote = Vote::updateOrCreate(
            [
                'central_doctor_id' => $request->central_doctor_id,
                'central_patient_id' => $user_id
            ],
            [
                'vote' => $request->vote,
                'comments' => $request->comments ?? null,
            ]
        );

        return ResponseBuilder::success($vote->toArray());
    }

    /**
     * @OA\Get (
     *   path="/api/mobile/profile/votes/{id}",
     *   summary="get central patient vote",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return Response
     */
    public function getCentralPatientVote($id, Request $request): Response
    {
        $lang = $request->header('lang', "fr");

        $vote = Vote::with([
            'doctor.specialities',
        ])->find($id);
        if (!$vote) {
            return ResponseBuilder::asError(422)->withMessage('vote_not_found')->build();
        }

        return ResponseBuilder::success($vote->profileMobileToArray($lang));
    }

    /**
     * @OA\Put (
     *   path="/api/mobile/profile/votes/{id}",
     *   summary="update central patient vote",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return Response
     */
    public function updateCentralPatientVotes($id, Request $request): Response
    {
        $lang = $request->header('lang', "fr");

        $vote = Vote::with([
            'doctor.specialities',
        ])->find($id);
        if (!$vote) {
            return ResponseBuilder::asError(422)->withMessage('vote_not_found')->build();
        }

        $rules = [
            'vote' => 'required|integer|in:1,2,3,4,5',
            'comments' => 'nullable|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $vote->vote = $request->vote;
        $vote->comments = $request->comments ?? null;
        $vote->save();

        return ResponseBuilder::success($vote->profileMobileToArray($lang));
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/mobile/profile/votes/{id}",
     *    summary="delete central patient vote",
     *    tags={"MOBILE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="votes id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function deleteCentralPatientVotes($id): Response
    {
        $vote = Vote::find($id);
        if (!$vote) {
            return ResponseBuilder::asError(422)->withMessage('vote_not_found')->build();
        }
        $vote->delete();

        return ResponseBuilder::success();
    }
}
