<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralPatient;
use App\Models\Central\Vote;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class VoteController extends Controller
{

    /**
     * Create a new InvoiceController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:votes-list', ['only' => ['index']]);
        $this->middleware('permission:votes-delete', ['only' => ['destroy']]);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/votes",
     *   tags={"BACKOFFICE"},
     *   summary="Get all comments or by cabinet",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param string $id
     */
    public function index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $listVotes = Vote::orderBy($order_by, $order);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $listVotes = $listVotes->where(
                DB::raw("CONCAT(comments, ' ', vote)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('doctor_id') && $request->filled('doctor_id')) {
            $listVotes = $listVotes->where("central_doctor_id", $request->doctor_id);
        }

        if ($request->has('patient_id') && $request->filled('patient_id')) {
            $listVotes = $listVotes->where("central_patient_id", $request->patient_id);
        }

        $listVotes = $listVotes->paginate($offset, ['*'], 'page', $page);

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
            'patient_full_name' => optional($vote->patient)->last_name || optional($vote->patient)->first_name
                ? trim((optional($vote->patient)->last_name ?: '') . ' ' . (optional($vote->patient)->first_name ?: ''))
                : null,
            'doctor_id' => optional($vote->doctor)->id,
            'doctor_full_name' => optional($vote->doctor)->name,
            'comments' => $vote->comments ?? null,
            'vote' => $vote->vote ?? null,
            'created_at' => $vote->created_at ? $vote->created_at->toIso8601String() : null,
            'created_at_timestamp' => $vote->created_at ? Carbon::parse($vote->created_at)->timestamp : null,
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/votes/doctors",
     *   tags={"BACKOFFICE"},
     *   summary="Get all comments or by cabinet",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param string $id
     */
    public function listDoctors(Request $request)
    {
        $offset = 10;
        $page = 1;
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'desc');


        $doctors = CentralDoctor::orderBy($order_by, $order);
        $votesIds = Vote::pluck('central_doctor_id')->toarray();
        $doctors = $doctors->whereIn('id', $votesIds);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $doctors = $doctors->where(
                DB::raw("name"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $doctors = $doctors->paginate($offset, ['*'], 'page', $page);

        foreach ($doctors as $key => $doctor) {
            $doctors[$key] = $this->doctorsToArray($doctor);
        }
        $data = array_merge($doctors->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function doctorsToArray(CentralDoctor $doctor)
    {
        return [
            'id' => $doctor->id,
            'name' => $doctor->name,
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/votes/patients",
     *   tags={"BACKOFFICE"},
     *   summary="Get all comments or by cabinet",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param string $id
     */
    public function listPatients(Request $request)
    {
        $offset = 10;
        $page = 1;
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'desc');


        $patients = CentralPatient::orderBy($order_by, $order);
        $votesIds = Vote::pluck('central_patient_id')->toarray();
        $patients = $patients->whereIn('id', $votesIds);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $patients = $patients->where(
                DB::raw("CONCAT(last_name, ' ', first_name)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $patients = $patients->paginate($offset, ['*'], 'page', $page);

        foreach ($patients as $key => $patient) {
            $patients[$key] = $this->patientToArray($patient);
        }
        $data = array_merge($patients->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function patientToArray(CentralPatient $patient)
    {
        return [
            'id' => $patient->id,
            'full_name' => ($patient->last_name ?? '') . ' ' . ($patient->first_name ?? ''),
        ];
    }


    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/votes/{id}",
     *   summary="Delete vote",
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
        $vote = Vote::find($id);
        if (!$vote) return ResponseBuilder::asError(404)->withMessage('vote_not_found')->build();
        $vote->delete();
        return ResponseBuilder::success();
    }
}
