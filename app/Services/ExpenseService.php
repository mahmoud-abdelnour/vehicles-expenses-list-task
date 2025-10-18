<?php

namespace App\Services;

use App\Helpers\ReturnData;
use Illuminate\Http\Response;
use Exception;
use Illuminate\Support\Facades\DB;

use App\Models\Service;
use App\Models\InsurancePayment;
use App\Models\FuelEntry;
use App\Filters\IgnoreFilter;
use App\Filters\DateBetweenFilter;
use App\Filters\CostBetweenFilter;
use Spatie\QueryBuilder\Enums\FilterOperator;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class ExpenseService{

    protected $returnData;
    
    const MAX_LIMIT = 100;
    const PER_PAGE = 100;

    const ALLOWED_FILTERS = [
        'vehicle_name', 
        'plate_number', 
        'cost',
        'created_at',
    ];

    const ALLOWED_SORTS = [
        'created_at',
        'cost'
    ];

    const COLUMN_MAPS = [
        'fuelEntries'=> [
            'created_at' => 'fuel_entries.entry_date',
            'cost' => 'fuel_entries.cost',
            'vehicle_name' => 'vehicles.name',

        ],
        'insurancePayments' => [
            'created_at' => 'insurance_payments.contract_date',
            'cost' => 'insurance_payments.amount',
            'vehicle_name' => 'vehicles.name',

        ],
        'services' => [
            'created_at' => 'services.created_at',
            'cost' => 'services.total',
            'vehicle_name' => 'vehicles.name',
        ]
    ];

    public function __construct(ReturnData $returnData){
        $this->returnData = $returnData;
    }

    function expenses(){
        try{  
            
            $finalFilters = $this->mapRequest();
            $filters = $finalFilters['filter'] ?? [];
            $sorts = $finalFilters['sort'] ?? [];
        

            $typeFilterArray = [];
            $typeFilter = request('filter.type');
            if(!empty($typeFilter)){
                $typeFilterArray = explode(",",$typeFilter);
            }


            $queries = [];
            if(in_array('fuel_entries',$typeFilterArray) || empty($typeFilterArray)){
                $fuelEntries = DB::table("vehicles")
                                    ->join('fuel_entries', 'vehicles.id', '=', 'fuel_entries.vehicle_id' )
                                    ->select(
                                            'vehicles.id as id', 
                                            'vehicles.name as vehicle_name', 
                                            'vehicles.plate_number', 
                                            'fuel_entries.cost as cost', 
                                            'fuel_entries.entry_date as created_at', 
                                            DB::raw("'fuel_entry' as type"));
                            

                $queries[] = $fuelEntries = $this->processFilters($fuelEntries,$filters,'fuelEntries',self::COLUMN_MAPS);
            }



            if(in_array('insurance_payments',$typeFilterArray) || empty($typeFilterArray)){
                $insurance_payments = DB::table("vehicles")
                                        ->join('insurance_payments', 'vehicles.id', '=', 'insurance_payments.vehicle_id' )
                                        ->select(
                                            'vehicles.id as id', 
                                            'vehicles.name as vehicle_name', 
                                            'vehicles.plate_number',
                                            'insurance_payments.amount as cost', 
                                            'insurance_payments.contract_date as created_at', 
                                            DB::raw("'insurance_payment' as type"));
                $queries[] =  $insurance_payments = $this->processFilters($insurance_payments,$filters,'insurancePayments',self::COLUMN_MAPS);
            }



            if(in_array('services',$typeFilterArray) || empty($typeFilterArray)){
                $services = DB::table("vehicles")
                                ->join('services', 'vehicles.id', '=', 'services.vehicle_id' )
                                ->select(
                                    'vehicles.id as id', 
                                    'vehicles.name as vehicle_name', 
                                    'vehicles.plate_number',
                                    'services.total as cost', 
                                    'services.created_at as created_at', 
                                    DB::raw("'service' as type"));

                $queries[] = $services = $this->processFilters($services,$filters,'services',self::COLUMN_MAPS);
            }


            $results = [];
            if(!empty($queries)){

                $finalQuery = null;
                foreach($queries as $i=>$query){

                    if($i == 0){
                        $finalQuery = $query;
                    }else{
                        $finalQuery = $finalQuery->unionAll($query);
                    }

                }

                $finalQuery = $this->processSort($finalQuery,$sorts);

                $topRowsCount = request('topRowsCount');
                if($topRowsCount > self::MAX_LIMIT || empty($topRowsCount)){
                    $results = $finalQuery->cursorPaginate(self::PER_PAGE);
                }else{
                    $results = $finalQuery->limit($topRowsCount)->get();
                }

            }



            return $this->returnData->create(
                [],
                Response::HTTP_OK,
                $results,
                [trans('Vehicles Expenses List')]
            );
        }catch(Exception $e){
            logger()->error('can not get vehicles expenses list', [
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
            ]);

            return $this->returnData->create(
                ['can not get expense list'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
                []
            );
        }   
    }

    function mapRequest(){
        $request = request()->query();
        foreach($request as $key=>$values){
            if($key == 'filter'){
                foreach($values as $k=>$val){
                        $filters = [];
                        $filter_values = is_string($val) ? explode(',', $val) : (array)$val;
                        foreach ($filter_values as $v) {
                            $v = trim($v);
                            if (str_contains($k, '.between')) {
                                $filters['between'] = array_map('trim', $filter_values);
                            }elseif (preg_match('/^(>=|<=|>|<)(.*)$/', $v, $matches)) {
                                $filters[$matches[1]] = trim($matches[2]);
                                break;
                            } elseif (count($filter_values) > 1) {
                                $filters['in'] = $filter_values;
                                break;
                            } else {
                                $filters['='] = $v;
                            }
                        }

                        if (str_contains($k, '.between')) {
                            $filterKey =  explode('.', $k)[0];
                            $matchingBetween = array_key_exists('between',$filters);
                            if(in_array($filterKey,self::ALLOWED_FILTERS) && $matchingBetween ){
                                $finalFilters[$key][$k] = $filters['between'];
                            }
                        }elseif(in_array($k,self::ALLOWED_FILTERS)){
                            $finalFilters[$key][$k] = $filters;
                        }
                }
            }

            if($key == 'sort'){
                $sortFields = explode(',', $values);
                $finalFilters['sort'] = [];
                foreach ($sortFields as $field) {
                    $field = trim($field);
                    $direction = str_starts_with($field, '-') ? 'DESC' : 'ASC';
                    $field = ltrim($field, '-');
                    if(in_array($field,self::ALLOWED_SORTS)){
                        $finalFilters['sort'][$field] = $direction;
                    }
                }
            }
        }
        return $finalFilters;
    }

    function processFilters($query,$filters,$type,$columnMaps = []){
        foreach($filters as $key=>$filter){
            if (str_contains($key, '.between')) {
                $filterKey =  explode('.', $key)[0];
                if(count($filter) == 2 ){
                    $mapped = $columnMaps[$type][$filterKey];
                    if(!empty($mapped)){
                        $searchKey = $mapped;
                    }else{
                        $searchKey = $filterKey;
                    }

                    if($filterKey == 'created_at'){
                        $query = $query->where(function($q) use($filter,$searchKey){
                           $q->whereDate($searchKey, '>=', $filter[0]);
                           $q->whereDate($searchKey, '<=', $filter[1]);
                        });
                    }else{
                        $query = $query->whereBetween($searchKey,$filter);
                    }
                }
            }else{
                $mapped = $columnMaps[$type][$key];
                if(!empty($mapped)){
                    $searchKey = $mapped;
                }else{
                    $searchKey = $key;
                }

                foreach($filter as $k=>$f){
                    if($k == 'in'){
                        $query = $query->where(function($q) use($f,$searchKey) {
                           foreach ($f as $word) {
                                if(!empty($word)){
                                    $q->orWhere($searchKey, 'LIKE', "%{$word}%");
                                }
                            } 
                        });
                    }elseif($k == '=' && !empty($f)){
                        $query = $query->where($searchKey, 'LIKE', "%{$f}%");
                    }elseif(in_array($k,['<','<=','>','>='])){
                        if(!empty($f)){
                            $query = $query->where($searchKey, $k ,$f);
                        }
                    }
                }
            }
        }
        return $query;
    }

    function processSort($query,$sorts){
        if($query){

             if (empty($sorts)) {
                return $query->orderBy('created_at', 'DESC');
            }

            foreach($sorts as $sort=>$direction){
                $query = $query->orderBy($sort, $direction); 
            }
        }
        return $query;
    }


    //using spatie query builder package
    function expensesSpatieQueryBuilder(){
        try{  

            $typeFilterArray = [];
            $typeFilter = request('filter.type');
            if(!empty($typeFilter)){
                $typeFilterArray = explode(",",$typeFilter);
            }

            $queries = [];
            if(in_array('fuel_entries',$typeFilterArray) || empty($typeFilterArray)){
                $queries[] = $fuelEntries = QueryBuilder::for(
                        FuelEntry::query()
                            ->join('vehicles', 'vehicles.id', '=', 'fuel_entries.vehicle_id')
                            ->select(
                                'vehicles.id as id', 
                                'vehicles.name as vehicle_name',
                                'vehicles.plate_number',
                                'fuel_entries.cost as cost',
                                'fuel_entries.entry_date as created_at',
                                DB::raw("'fuel_entry' as type")
                            )
                    )
                    ->allowedFilters([
                        AllowedFilter::partial('vehicle_name', 'vehicles.name'),
                        AllowedFilter::partial('plate_number', 'vehicles.plate_number'),
                        AllowedFilter::partial('created_at', 'fuel_entries.entry_date'),
                        AllowedFilter::exact('cost', 'fuel_entries.cost'),
                        AllowedFilter::scope('cost_greater'),
                        AllowedFilter::scope('cost_less'),
                        AllowedFilter::custom('cost_between', new \App\Filters\CostBetweenFilter(), 'fuel_entries.cost'),
                        AllowedFilter::scope('created_before'),
                        AllowedFilter::scope('created_after'),
                        AllowedFilter::custom('created_between', new \App\Filters\DateBetweenFilter(), 'fuel_entries.entry_date'),
                        AllowedFilter::custom('type', new IgnoreFilter()),
                    ])
                    ->allowedSorts(['created_at', 'cost']);
            }


            if(in_array('insurance_payments',$typeFilterArray) || empty($typeFilterArray)){
                $queries[] = $fuelEntries = QueryBuilder::for(
                        InsurancePayment::query()
                            ->join('vehicles', 'vehicles.id', '=', 'insurance_payments.vehicle_id')
                            ->select(
                                'vehicles.id as id', 
                                'vehicles.name as vehicle_name', 
                                'vehicles.plate_number',
                                'insurance_payments.amount as cost', 
                                'insurance_payments.contract_date as created_at', 
                                DB::raw("'insurance_payment' as type")
                            )
                    )
                    ->allowedFilters([
                        AllowedFilter::partial('vehicle_name', 'vehicles.name'),
                        AllowedFilter::partial('plate_number', 'vehicles.plate_number'),
                        AllowedFilter::partial('created_at', 'insurance_payments.contract_date'),
                        AllowedFilter::exact('cost', 'insurance_payments.amount'),
                        AllowedFilter::scope('cost_greater'),
                        AllowedFilter::scope('cost_less'),
                        AllowedFilter::custom('cost_between', new \App\Filters\CostBetweenFilter(), 'insurance_payments.amount'),
                        AllowedFilter::scope('created_before'),
                        AllowedFilter::scope('created_after'),
                        AllowedFilter::custom('created_between', new \App\Filters\DateBetweenFilter(), 'insurance_payments.contract_date'),
                        AllowedFilter::custom('type', new IgnoreFilter()),
                    ])
                    ->allowedSorts(['created_at', 'cost']);
            }


            if(in_array('services',$typeFilterArray) || empty($typeFilterArray)){
                $queries[] = $fuelEntries = QueryBuilder::for(
                        Service::query()
                            ->join('vehicles', 'vehicles.id', '=', 'services.vehicle_id')
                            ->select(
                                'vehicles.id as id', 
                                'vehicles.name as vehicle_name', 
                                'vehicles.plate_number',
                                'services.total as cost', 
                                'services.created_at as created_at', 
                                DB::raw("'service' as type")
                            )
                    )
                    ->allowedFilters([
                        AllowedFilter::partial('vehicle_name', 'vehicles.name'),
                        AllowedFilter::partial('plate_number', 'vehicles.plate_number'),
                        AllowedFilter::partial('created_at', 'services.created_at'),
                        AllowedFilter::exact('cost', 'services.total'),
                        AllowedFilter::scope('cost_greater'),
                        AllowedFilter::scope('cost_less'),
                        AllowedFilter::custom('cost_between', new \App\Filters\CostBetweenFilter(), 'services.total'),
                        
                        AllowedFilter::scope('created_before'),
                        AllowedFilter::scope('created_after'),
                        AllowedFilter::custom('created_between', new \App\Filters\DateBetweenFilter(), 'services.created_at'),
                        AllowedFilter::custom('type', new IgnoreFilter()),

                    ])
                    ->allowedSorts(['created_at', 'cost']);
            }

            $results = [];
            if(!empty($queries)){
                $finalQuery = null;
                foreach($queries as $i=>$query){
                    if($i == 0){
                        $finalQuery = $query;
                    }else{
                        $finalQuery = $finalQuery->unionAll($query);
                    }
                }

                $finalQuery = $finalQuery->defaultSort('-created_at'); 


                $topRowsCount = request('topRowsCount');
                if($topRowsCount > self::MAX_LIMIT || empty($topRowsCount)){
                    $results = $finalQuery->cursorPaginate(self::PER_PAGE);                    
                }else{
                    $results = $finalQuery->limit($topRowsCount)->get();
                }
            }


            return $this->returnData->create(
                [],
                Response::HTTP_OK,
                $results,
                [trans('Vehicles Expenses List')]
            );
        }catch(Exception $e){
            logger()->error('can not get vehicles expenses list', [
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
            ]);

            return $this->returnData->create(
                ['can not get vehicles expense list'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
                []
            );
        }   
        
    }

 

}