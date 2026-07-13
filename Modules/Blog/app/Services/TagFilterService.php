<?php

namespace Modules\Blog\Services;

use App\Filters\FieldFilter;
use App\Filters\SortFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pipeline\Pipeline;
use Modules\Blog\Models\Tag;

class TagFilterService
{
    private const FIELDS = ['name', 'slug'];

    private const SORT_FIELDS = ['name', 'slug', 'created_at'];

    public function apply(\Illuminate\Http\Request $request): LengthAwarePaginator
    {
        $query = Tag::query()->withCount('articles');

        return app(Pipeline::class)
            ->send($query)
            ->through([
                new FieldFilter(self::FIELDS),
                new SortFilter(self::SORT_FIELDS, 'name', 'asc'),
            ])
            ->thenReturn()
            ->paginate($request->input('per_page', 15));
    }
}
