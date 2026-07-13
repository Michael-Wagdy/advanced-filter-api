<?php

namespace App\Filters;

use App\Filters\Concerns\Operators;
use Closure;
use Illuminate\Database\Eloquent\Builder;

class RelationFilter
{
    use Operators;

    /**
     * @param  array<string, array{fields: string[], relation?: string, nestedRelation?: string}>  $relations
     */
    public function __construct(
        private readonly array $relations,
    ) {}

    public function handle(Builder $query, Closure $next): Builder
    {
        $filters = request()->input('filter', []);

        foreach ($filters as $field => $conditions) {
            if (! is_array($conditions)) {
                continue;
            }

            $parts = explode('.', $field);

            if (count($parts) === 2) {
                $this->handleRelation($query, $parts, $conditions);
            } elseif (count($parts) >= 3) {
                $this->handleNestedRelation($query, $parts, $conditions);
            }
        }

        return $next($query);
    }

    private function handleRelation(Builder $query, array $parts, array $conditions): void
    {
        [$relation, $column] = $parts;

        if (! isset($this->relations[$relation])) {
            return;
        }

        $config = $this->relations[$relation];

        if (! in_array($column, $config['fields'])) {
            return;
        }

        $this->whereHasRelation($query, $relation, $column, $conditions);
    }

    private function handleNestedRelation(Builder $query, array $parts, array $conditions): void
    {
        $relationKey = $parts[0].'.'.$parts[1];
        $column = $parts[2];

        if (! isset($this->relations[$relationKey])) {
            return;
        }

        $config = $this->relations[$relationKey];

        if (! in_array($column, $config['fields'])) {
            return;
        }

        $this->whereHasNestedRelation(
            $query,
            $config['relation'],
            $config['nestedRelation'],
            $column,
            $conditions,
        );
    }
}
