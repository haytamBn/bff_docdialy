<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\PackObject;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class PackObjectController extends Controller
{

    /**
     * Create a new MedicineController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:subscriptions-list|subscriptions-create|subscriptions-edit|subscriptions-delete',
            ['only' => ['index', 'store']]);
        $this->middleware('permission:subscriptions-create', ['only' => ['create', 'store', 'import', 'export']]);
        $this->middleware('permission:subscriptions-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:subscriptions-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/pack_objects",
     *   tags={"BACKOFFICE"},
     *   summary="Get pack objects",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function index(Request $request)
    {
        $objects = PackObject::query()
            ->whereIn('object', [
                'USER',
                'PATIENT',
                'STORAGE',
                'TELECONSULTATION',
                'SMS',
            ])
            ->get();
        $data = [];
        foreach ($objects as $object) {
            $data[] = $this->toArray($object);
        }
        return ResponseBuilder::success($data);

    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(PackObject $object)
    {
        return [
            'id' => $object->id,
            'name' => $object->name,
            'object' => $object->object
        ];
    }

}

