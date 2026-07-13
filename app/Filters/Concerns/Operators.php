<?php

namespace App\Filters\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;

trait Operators
{
    private function applyOperator(Builder $query, string $field, string $operator, mixed $value): void
    {
        match ($operator) {
            'eq' => $query->where($field, $value),
            'gt' => $query->where($field, '>', $value),
            'gte' => $query->where($field, '>=', $value),
            'lt' => $query->where($field, '<', $value),
            'lte' => $query->where($field, '<=', $value),
            'like' => $query->where($field, 'LIKE', "%{$value}%"),
            'in' => $query->whereIn($field, explode(',', $value)),
            'empty' => $query->where(function (Builder $q) use ($field) {
                $q->whereNull($field)->orWhere($field, '');
            }),
            'filled' => $query->whereNotNull($field)->where($field, '!=', ''),
        };
    }

    private function whereHasRelation(
        Builder $query,
        string $relation,
        string $column,
        array $conditions,
    ): void {
        $query->whereHas($relation, function (Builder $q) use ($column, $conditions) {
            foreach ($conditions as $operator => $value) {
                $this->applyOperator($q, $column, $operator, $value);
            }
        });
    }

    private function whereHasNestedRelation(
        Builder $query,
        string $parentRelation,
        string $childRelation,
        string $column,
        array $conditions,
    ): void {
        $query->whereHas($parentRelation, function (Builder $q) use ($childRelation, $column, $conditions) {
            $q->whereHas($childRelation, function (Builder $nq) use ($column, $conditions) {
                foreach ($conditions as $operator => $value) {
                    $this->applyOperator($nq, $column, $operator, $value);
                }
            });
        });
    }
}
