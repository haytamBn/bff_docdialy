<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Notes;
use App\User;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;


/**
 * Class UserController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Roles",
 *     description="API Endpoints of Roles"
 * )
 */
class NotesController extends Controller
{


    /**
     * Display a listing of the resource.
     *
     */
    public function __construct()
    {
        $this->middleware('permission:patient-list', ['only' => ['show', 'index', 'archived']]);
        $this->middleware('permission:patient-create', ['only' => ['store', 'show']]);
        $this->middleware('permission:patient-edit', ['only' => ['update', 'archive', 'unarchive']]);
        $this->middleware('permission:patient-delete', ['only' => ['destroy']]);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/patient/{patient_id}/notes",
     *   summary="Get Roles",
     *   tags={"Roles"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $patient_id
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function index($patient_id): \Symfony\Component\HttpFoundation\Response
    {
        //$user = Auth::user();
        /*$notes = Notes::where([
          [
            "patient_id", $patient_id
          ],
          [
            "doctor_id", $user->id
          ]
        ])->orderBy('created_at', 'desc')->get();*/
        $notes = Notes::where('patient_id', $patient_id)->orderBy('created_at', 'desc')->get();

        $data = [];
        foreach ($notes as $note) {
            $data[] = $this->toArray($note);
        }

        return ResponseBuilder::success($data);
    }

    /**
     * Transform the resource into an array.
     *
     * @param Notes $note
     * @return array
     */
    public function toArray(Notes $note): array
    {

        $doctor = User::find($note->doctor_id);
        return [
            'id' => $note->id,
            'note' => $note->note,
            'patient_id' => $note->patient_id,
            'doctor_id' => $note->doctor_id,
            'doctor' => $doctor->first_name . ' ' . $doctor->last_name,
            'created_at' => $note->created_at,
            'updated_at' => $note->updated_at
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/patients/{patient_id}/note",
     *   summary="Add note",
     *   tags={"Notes"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Note object",
     *         @OA\JsonContent(ref="#/components/schemas/NoteRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $patient_id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function store($patient_id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $rules = [
            'note' => 'required',
            'doctor_id' => 'required'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $note = Notes::create(['note' => $request->input('note'), 'doctor_id' => $request->input('doctor_id'), 'patient_id' => $patient_id]);

        if ($note) {
            return ResponseBuilder::success($note);
        }
        return ResponseBuilder::error(500);

    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/patients/{patient_id}/note/{note_id}",
     *   summary="Update Note",
     *     @OA\Parameter(
     *         name="patient_id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *     @OA\Parameter(
     *         name="note id",
     *         in="path",
     *         required=true,
     *         description="note id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Note object",
     *         @OA\JsonContent(ref="#/components/schemas/NoteRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $patient_id
     * @param $note_id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function update($patient_id, $note_id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();
        $rules = [
            'note' => 'required',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $note = Notes::find($note_id);
        if ($note->doctor_id !== $user->id) {
            return ResponseBuilder::asError(401)->withMessage('not_note_author')->build();
        }
        $note->update(['note' => $request->get('note')]);
        $note->save();
        return ResponseBuilder::asSuccess(200)->withMessage('note_updated_successfully')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenant/patients/{patient_id}/note/{note_id}",
     *   summary="Delete Note",
     *   tags={"Type", "Settings"},
     *
     *    @OA\Parameter(
     *         name="patient_id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *    @OA\Parameter(
     *         name="note_id",
     *         in="path",
     *         required=true,
     *         description="note id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function destroy($patient_id, $note_id): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();
        $note = Notes::find($note_id);
        if ($note->doctor_id !== $user->id) {
            return ResponseBuilder::asError(401)->withMessage('not_note_author')->build();
        }
        $note = Notes::find($note_id);
        if ($note) {
            $note->delete();
            return ResponseBuilder::asSuccess(200)->withMessage('note_delete_successfully')->build();
        }
        return ResponseBuilder::asError(422)->withMessage('Appointment not found')->build();

    }
}
