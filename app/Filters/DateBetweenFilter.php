<?php

namespace App\Filters;

use Spatie\QueryBuilder\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class DateBetweenFilter implements Filter
{
    public function __invoke(Builder $query, $dates, string $property){

        if (count($dates) === 2) {
            [$start, $end] = array_map('trim', $dates);
            $query->whereBetween("{$property}", [$start, $end]);
        }

        return $query;
    }
}
