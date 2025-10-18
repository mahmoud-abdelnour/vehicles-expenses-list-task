<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Database\Query\Builder;
use Carbon\Carbon;

class InsurancePayment extends Model
{
    public function scopeCreatedBefore(Builder $query, $date): Builder{
        return $query->whereDate('insurance_payments.contract_date', '<=', Carbon::parse($date));
    }

    public function scopeCreatedAfter(Builder $query, $date): Builder{
        return $query->whereDate('insurance_payments.contract_date', '>=', Carbon::parse($date));
    }

    public function scopeCreatedBetween(Builder $query, $date): Builder{
        return $query->whereDate('insurance_payments.contract_date', '>=', Carbon::parse($date)) 
                     ->whereDate('insurance_payments.contract_date', '<=', Carbon::parse($date));
    }


    public function scopeCostGreater(Builder $query, $value): Builder{
        return $query->where('amount', '>=', $value);
    }

    public function scopeCostLess(Builder $query, $value): Builder{
        return $query->where('amount', '<=', $value );
    }

    public function scopeCostBetween(Builder $query, $value): Builder{
        return $query->where('amount', '>=', $value ) 
                     ->where('amount', '<=', $value);
    }
}
