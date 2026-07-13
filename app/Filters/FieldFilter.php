<?php

namespace App\Filters;

use App\Filters\Concerns\Operators;
use Closure;
use Illuminate\Database\Eloquent\Builder;

class FieldFilter
{
    use Operators;

    public function __construct(
        private readonly array $fields,
    ) {}

    public function handle(Builder $query, Closure $next): Builder
    {
        $filters = request()->input('filter', []);

        foreach ($filters as $field => $conditions) {
            if (! in_array($field, $this->fields)) {
                continue;
            }

            if (! is_array($conditions)) {
                continue;
            }

            foreach ($conditions as $operator => $value) {
                $this->applyOperator($query, $field, $operator, $value);
            }
        }

        return $next($query);
    }
}
