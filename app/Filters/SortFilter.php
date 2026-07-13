<?php

namespace App\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;

class SortFilter
{
    public function __construct(
        private readonly array $allowedFields,
        private readonly string $defaultField = 'created_at',
        private readonly string $defaultDirection = 'desc',
    ) {}

    public function handle(Builder $query, Closure $next): Builder
    {
        $sort = request()->input('sort');

        if ($sort && filled($sort)) {
            $descending = str_starts_with($sort, '-');
            $field = $descending ? substr($sort, 1) : $sort;

            if (in_array($field, $this->allowedFields)) {
                $query->orderBy($field, $descending ? 'desc' : 'asc');

                return $next($query);
            }
        }

        $query->orderBy($this->defaultField, $this->defaultDirection);

        return $next($query);
    }
}
