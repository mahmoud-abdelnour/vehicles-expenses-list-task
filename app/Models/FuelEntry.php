<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Database\Query\Builder;

class FuelEntry extends Model
{
    public function scopeCreatedBefore(Builder $query, $date): Builder{
        return $query->whereDate('fuel_entries.entry_date', '<=', Carbon::parse($date));
    }

    public function scopeCreatedAfter(Builder $query, $date): Builder{
        return $query->whereDate('fuel_entries.entry_date', '>=', Carbon::parse($date));
    }

    public function scopeCreatedBetween(Builder $query, $date): Builder{
        return $query->whereDate('fuel_entries.entry_date', '>=', Carbon::parse($date)) 
                     ->whereDate('fuel_entries.entry_date', '<=', Carbon::parse($date));
    }


    public function scopeCostGreater(Builder $query, $value): Builder{
        return $query->where('cost', '>=', $value);
    }

    public function scopeCostLess(Builder $query, $value): Builder{
        return $query->where('cost', '<=', $value );
    }

    public function scopeCostBetween(Builder $query, $value): Builder{
        return $query->where('cost', '>=', $value ) 
                     ->where('cost', '<=', $value);
    }
}
