<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Responses\ApiResponse;
use App\Services\ExpenseService;
use App\Http\Controllers\Controller;


class ExpensesController extends Controller{
        
    protected $apiResponse;

    public function __construct(  ExpenseService $expenseService,ApiResponse $apiResponse){
        $this->expenseService = $expenseService;
        $this->apiResponse = $apiResponse;
    }

    function list(){
        $response = $this->expenseService->expenses();
        return $this->apiResponse
            ->setData($response['data'] ?? [])
            ->setMessages($response['messages'] ?? [])
            ->setErrors($response['errors'] ?? [])
            ->setCode($response['code'])
            ->create();
    }


    function listSpatiesQueryBuilder(){
        $response = $this->expenseService->expensesSpatieQueryBuilder();
        return $this->apiResponse
            ->setData($response['data'] ?? [])
            ->setMessages($response['messages'] ?? [])
            ->setErrors($response['errors'] ?? [])
            ->setCode($response['code'])
            ->create();
    }


}