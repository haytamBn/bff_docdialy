<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Feedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;

class FeedBackController extends Controller
{
    /**
     * Create a new ExamController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/feedback",
     *   tags={"BACKOFFICE"},
     *   summary="Get feedback",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function  index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $feedback = Feedback::orderBy($order_by, $order);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->toDateString();
            $end_date = Carbon::createFromTimestamp($request->end_date)->toDateString();
            $feedback = $feedback->whereDate('created_at', '>=', $start_date)->whereDate('created_at', '<=', $end_date);
        }
        if ($request->has('type_id') && $request->filled('type_id')) {
            $feedback = $feedback->where('feedback_type_id', $request->type_id);
        }

        $feedback = $feedback->paginate($offset, ['*'], 'page', $page);
        $data = array_merge($feedback->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
    
    

}

