<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Vote;
use Auth;
use Carbon\Carbon;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ConfigVoteController extends Controller
{
    /**
     * Create a new ConfigVoteController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete', ['only' => ['list', 'store']]);
        $this->middleware('permission:setting-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:setting-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/votes",
     *   tags={"CONFIG_VOTES"},
     *   summary="Get config votes",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $user_id = Auth::id();
        $votes = Vote::whereHas('doctor', function ($query) use ($user_id) {
            $query->where('tenant_doctor_id', $user_id);
        });

        $listVotes = $votes->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        foreach ($listVotes as $key => $vote) {
            $listVotes[$key] = $this->voteToArray($vote);
        }
        $data = array_merge($listVotes->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function voteToArray(Vote $vote)
    {
        return [
            'id' => $vote->id,
            'patient_first_name' => optional($vote->patient)->first_name ?? null,
            'patient_last_name' => optional($vote->patient)->last_name ?? null,
            'comments' => $vote->comments,
            'vote' => $vote->vote,
            'created_at' => $vote->created_at->toISOString() ?? null,
            'created_at_timestamp' => Carbon::parse($vote->created_at)->timestamp ?? null,
        ];
    }
}
