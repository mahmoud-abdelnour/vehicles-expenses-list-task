<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Database\Query\Builder;
use Carbon\Carbon;

class Service extends Model
{
    public function scopeCreatedBefore(Builder $query, $date): Builder{
        return $query->whereDate('services.created_at', '<=', Carbon::parse($date));
    }

    public function scopeCreatedAfter(Builder $query, $date): Builder{
        return $query->whereDate('services.created_at', '>=', Carbon::parse($date));
    }

    public function scopeCreatedBetween(Builder $query, $date): Builder{
        return $query->whereDate('services.created_at', '>=', Carbon::parse($date)) 
                     ->whereDate('services.created_at', '<=', Carbon::parse($date));
    }

    public function scopeCostGreater(Builder $query, $value): Builder{
        return $query->where('total', '>=', $value);
    }

    public function scopeCostLess(Builder $query, $value): Builder{
        return $query->where('total', '<=', $value );
    }

    public function scopeCostBetween(Builder $query, $value): Builder{
        return $query->where('total', '>=', $value ) 
                     ->where('total', '<=', $value);
    }
}
