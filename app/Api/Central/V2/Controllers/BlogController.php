<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Blog;
use App\Services\BlogsDocuments\Create as CreateDocument;
use App\Services\BlogsDocuments\Destroy as DestroyDocument;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    /**
     * Create a new BlogController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:blog-list', ['only' => ['index', 'show']]);
        $this->middleware('permission:blog-create', ['only' => ['store']]);
        $this->middleware('permission:blog-edit', ['only' => ['update']]);
        $this->middleware('permission:blog-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/blog",
     *   tags={"BACKOFFICE"},
     *   summary="Get all blogs",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function  index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $listBlog = Blog::orderBy($order_by, $order);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $listBlog = $listBlog->where(
                DB::raw("CONCAT(title, ' ', content, ' ', share_at)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('status') && $request->filled('status')) {
            $listBlog = $listBlog->where('active', $request->status);
        }

        if ($request->has('lang') && $request->filled('lang')) {
            $listBlog = $listBlog->where('lang', $request->lang);
        }

        $listBlog = $listBlog->paginate($offset, ['*'], 'page', $page);
        $data = array_merge($listBlog->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/blog",
     *   summary="Add blog",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="City object",
     *         @OA\JsonContent(ref="#/components/schemas/BlogRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function store(Request $request)
    {
        $rules = [
            'lang' => 'required|string',
            'title' => 'required|string',
            'content' => 'required',
            'share_at' => 'required|integer',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($request->hasFile('file')) {
            $rulesDocument = [
                'file' => 'mimes:png,jpeg,jpg',
                'file_name' => 'string',
                'size' => 'numeric|max:10485760',
            ];

            $v = Validator::make($request->all(), $rulesDocument);
            if ($v->fails()) {
                return ResponseBuilder::error(422, [], $v->errors()->messages());
            }
        }

        $data = $request->all();
        $data['slug'] = Str::slug($request->title, '-');

        $blog = Blog::create($data);

        if ($request->hasFile('file')) {
            $document_creator = new CreateDocument($request, $blog->id);
            $document_creator->execute();
        }

        return ResponseBuilder::success($blog->toArray());
    }

    /**
     * Show Details blog
     *
     */
    public function show($id)
    {
        $blog = Blog::find($id);
        if (!$blog) {
            return ResponseBuilder::asError(404)->withMessage('blog not found')->build();
        }

        return ResponseBuilder::success($blog->toArray());
    }

    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/blog/{id}",
     *   summary="Update blog",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="blog id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="blog object",
     *         @OA\JsonContent(ref="#/components/schemas/BlogRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function update(Request $request, $id)
    {
        $blog = Blog::find($id);
        if (!$blog) return ResponseBuilder::asError(404)->withMessage('Blog not found')->build();


        $rules = [
            'title' => 'string',
            'share_at' => 'integer',
            'active' => 'boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($request->hasFile('file')) {
            $rulesDocument = [
                'file' => 'mimes:png,jpeg,jpg',
                'file_name' => 'string',
                'size' => 'numeric|max:10485760',
            ];

            $v = Validator::make($request->all(), $rulesDocument);
            if ($v->fails()) {
                return ResponseBuilder::error(422, [], $v->errors()->messages());
            }
            $document = $blog->documents()->first();

            if ($document) {
                $document_destroyer = new DestroyDocument($document, $request);
                $document_destroyer->execute();
            }
            $document_creator = new CreateDocument($request, $blog->id);
            $document_creator->execute();
        }

        $data = $request->all();
        $data['slug'] = Str::slug($request->title, '-');
        
        $blog->update($data);

        return ResponseBuilder::success($blog->toArray());
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/blog/{id}",
     *   summary="Delete blog",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="blog id"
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
        $blog = Blog::find($id);
        if (!$blog) return ResponseBuilder::asError(404)->withMessage('blog_not_found')->build();

        $blog->delete();
        return ResponseBuilder::success();
    }
}