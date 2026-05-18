<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Collection as SupportCollection;

class Controller extends BaseController
{
    /**
     * @OA\Info(
     *      version="2.0.0",
     *      title="DocDialy API V2 Documentation",
     *      description="DocDialy API Version 2 Documentation",
     *      @OA\Contact(
     *          email="mouhssine.soumairi@avaliance.com"
     *      )
     * )
     *
     *
     *
     */

    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    public function paginate($items, $perPage = 5, $page = null, $options = [])
    {
        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);
        $items = $items instanceof SupportCollection ? $items : SupportCollection::make($items);
        if($perPage == -1 || $perPage == 0) $perPage = ($items->count() > 0) ? $items->count() : 1;
        return new LengthAwarePaginator($items->forPage($page, $perPage)->values(), $items->count(), $perPage, $page, $options);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    function arrayToPaginate($all_data, $first_paginated_data, $second_paginated_data, $order_by, $order, $offset){

        $is_bigger = $first_paginated_data->total() > $second_paginated_data->total();

        return [
            'data' => $all_data,
            'order_by' => $order_by,
            'order' => $order,
            'current_page' => $is_bigger ? $first_paginated_data->currentPage() : $second_paginated_data->currentPage(),
            'per_page' => $offset,
            'to' => $is_bigger ? $first_paginated_data->lastItem() : $second_paginated_data->lastItem(),
            'total' => $is_bigger ? $first_paginated_data->total() : $second_paginated_data->total(),
            'first_page_url' => $is_bigger ? $first_paginated_data->url(1) : $second_paginated_data->url(1),
            'from' => $is_bigger ? $first_paginated_data->firstItem() : $second_paginated_data->firstItem(),
            'last_page' => $is_bigger ? $first_paginated_data->lastPage() : $second_paginated_data->lastPage(),
            'last_page_url' => $is_bigger ? $first_paginated_data->url($first_paginated_data->lastPage()) : $second_paginated_data->url($second_paginated_data->lastPage()),
            'next_page_url' => $is_bigger ? $first_paginated_data->nextPageUrl() : $second_paginated_data->nextPageUrl(),
            'path' => $is_bigger ? $first_paginated_data->url($first_paginated_data->currentPage()) : $second_paginated_data->url($second_paginated_data->currentPage()),
            'prev_page_url' => $is_bigger ? $first_paginated_data->previousPageUrl() : $second_paginated_data->previousPageUrl(),
        ];
    }
}
