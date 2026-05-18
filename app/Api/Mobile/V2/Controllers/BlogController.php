<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Blog;
use App\Models\Central\BlogActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class BlogController extends Controller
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
     * @OA\Get(
     *   path="/api/mobile/blogs",
     *   summary="Get all BLogs",
     *   description="list of blogs",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function index(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $offset = $request->query('offset', 4);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'share_at');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $blogs = Blog::query()
            ->where('lang', $lang)
            ->where('active', true)
            ->whereNotNull('content_mobile')
            ->where('share_at', '<=', now()->addDay()->startOfDay()->getTimestamp())
            ->orderBy($order_by, $order);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $blogs = $blogs->where(
                DB::raw("CONCAT(title, ' ', content_mobile)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $list_blogs = [];
        $blogs = $blogs->paginate($offset, ['*'], 'page', $page);
        foreach ($blogs as $key => $blog) {
            $list_blogs[$key] = $blog->mobileToArray();
        }
        return response()->json($list_blogs);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/mobile/blogs/{id}",
     *   summary="show specific blog",
     *   tags={"MOBILE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="blog id"
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function show(Request $request, $id): \Symfony\Component\HttpFoundation\Response
    {
        $lang = $request->header('lang', "fr");

        $blog = Blog::where(['id' => $id, 'active' => 'true', 'lang' => $lang])->where('share_at', '<=', now()->addDay()->startOfDay()->getTimestamp())->first();
        if (!$blog) {
            return ResponseBuilder::asError(404)->withMessage('blog_not_found')->build();
        }

        return ResponseBuilder::success($blog->mobileToArray());
    }

    /**
     * @OA\Get(
     *   path="/api/mobile/blogs/featured",
     *   summary="Get top 4 BLogs",
     *   description="list of featured 4 blogs",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function featured(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $offset = $request->query('offset', 4);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'share_at');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $blogs = Blog::query()
            ->where('lang', $lang)
            ->where('active', true)
            ->whereNotNull('content_mobile')
            ->where('share_at', '<=', now()->addDay()->startOfDay()->getTimestamp())
            ->orderBy($order_by, $order)
            ->limit($offset);

        $list_blogs = $blogs->get();
        foreach ($list_blogs as $key => $blog) {
            $list_blogs[$key] = $blog->mobileToArray();
        }
        return ResponseBuilder::success($list_blogs->toArray());
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/blog-activities",
     *   summary="visiting blog",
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
    public function blogVisiting(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $rules = [
            'blog_id' => 'nullable|exists:blogs,id',
            'ip_address' => 'nullable|ip',
            'location_country' => 'nullable|string',
            'location_city' => 'nullable|string',
            'ip_address_data' => 'nullable|json',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $blogActivityExists = BlogActivity::where('blog_id', $request->blog_id)->where('ip_address', $request->ip_address);

        if (!$blogActivityExists->exists()) {
            $blogActivity = new BlogActivity();
            $blogActivity->blog_id = $request->blog_id;
            $blogActivity->ip_address = $request->ip_address;
            $blogActivity->location_country = $request->location_country;
            $blogActivity->location_city = $request->location_city;
            $blogActivity->ip_address_data = $request->ip_address_data;
            $blogActivity->source = 'mobile';

            if ($blogActivity->save()) {
                $data = $blogActivity->toArray();
                return ResponseBuilder::success($data);
            }

            return ResponseBuilder::error(500);
        }

        return ResponseBuilder::success();
    }
}
