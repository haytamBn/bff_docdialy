<?php

namespace App\Services;

use Illuminate\Http\Request;

class Service
{
    protected $result = [];
    protected $request;

    public function __construct(Request $request)
    {
        $this->result = [
            'success' => false,
            'data' => [],
            'errors' => [],
        ];
        $this->request = $request;
    }

    public function execute(){
        return $this->result;
    }


}