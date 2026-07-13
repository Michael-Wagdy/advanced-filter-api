<?php

namespace Modules\Blog\Services;

use App\Filters\FieldFilter;
use App\Filters\RelationFilter;
use App\Filters\SearchFilter;
use App\Filters\SortFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pipeline\Pipeline;
use Modules\Blog\Models\Article;

class ArticleFilterService
{
    private const DIRECT_FIELDS = ['status', 'view_count', 'published_at', 'category_id', 'user_id'];

    private const SORT_FIELDS = ['title', 'view_count', 'created_at', 'published_at', 'status'];

    private const SEARCH_COLUMNS = ['title', 'body'];

    private const RELATIONS = [
        'category' => ['fields' => ['slug', 'name']],
        'user' => ['fields' => ['name', 'email']],
        'comments.user' => [
            'relation' => 'comments',
            'nestedRelation' => 'user',
            'fields' => ['name', 'email'],
        ],
    ];

    public function apply(\Illuminate\Http\Request $request): LengthAwarePaginator
    {
        $query = Article::query()
            ->with(['user', 'category', 'tags', 'comments.user'])
            ->withCount('comments');

        return app(Pipeline::class)
            ->send($query)
            ->through([
                new FieldFilter(self::DIRECT_FIELDS),
                new RelationFilter(self::RELATIONS),
                new SearchFilter(self::SEARCH_COLUMNS),
                new SortFilter(self::SORT_FIELDS),
            ])
            ->thenReturn()
            ->paginate($request->input('per_page', 15));
    }
}
