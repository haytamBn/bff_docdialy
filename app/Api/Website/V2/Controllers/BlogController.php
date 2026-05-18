<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Central\Blog;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Illuminate\Support\Facades\Validator;
use App\Models\Central\BlogActivity;


/**
 * Class BlogController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Website blog",
 *     description="API Endpoints of Authentification"
 * )
 */
class BlogController extends Controller
{

    /**
     * get blog
     * @return Response
     *
     * @OA\Get(
     *   path="/api/weblogbsite/blog",
     *   summary="Get BLog",
     *   description="list of blog",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="Blog",
     *         in="query",
     *         description="the number of BLog(default=12)"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $email
     */
    public function  index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'disc');
        $lang = $request->header('lang', "fr");

        $listBlog = Blog::where('lang', $lang)->where('share_at', '<=', time())->where('active', 'true')->orderBy($order_by, $order);

        $listBlog = $listBlog->paginate($offset, ['*'], 'page', $page);
        $data = array_merge($listBlog->toArray(), ['order_by' => $order_by, 'order' => $order, 'time' => time()]);
        return ResponseBuilder::success($data);
    }



    /**
     * Show Details blog
     *
     */
    public function show(Request $request, $slug)
    {
        $lang = $request->header('lang', "fr");

        $blog = Blog::where(['slug' => $slug, 'active' => 'true', 'lang' => $lang])->where('share_at', '<=', time())->first();
        if (!$blog) {
            return ResponseBuilder::asError(404)->withMessage('blog_not_found')->build();
        }

        return ResponseBuilder::success($blog->toArray());
    }


    /**
     * @OA\Patch (
     *   path="/api/website/blog-visiting",
     *   summary="visiting blog",
     *   tags={"Website"},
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
    public function blogVisiting(Request $request)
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

            if ($blogActivity->save()) {
                $data = $blogActivity->toArray();
                return ResponseBuilder::success($data);
            } else {
                return ResponseBuilder::error(500);
            }
        }

        return ResponseBuilder::success();
    }
}
