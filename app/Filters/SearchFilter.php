<?php

namespace App\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;

class SearchFilter
{
    public function __construct(
        private readonly array $columns,
        private readonly string $param = 'search',
    ) {}

    public function handle(Builder $query, Closure $next): Builder
    {
        $search = request()->input($this->param);

        if (! $search || ! filled($search)) {
            return $next($query);
        }

        $driver = $query->getModel()->getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $query->where(function (Builder $q) use ($search) {
                foreach ($this->columns as $index => $column) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $q->{$method}($column, 'LIKE', "%{$search}%");
                }
            });
        } else {
            $query->whereFullText($this->columns, $search);
        }

        return $next($query);
    }
}
