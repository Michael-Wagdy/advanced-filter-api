<?php

namespace Modules\Blog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Blog\Http\Resources\ArticleResource;
use Modules\Blog\Services\ArticleFilterService;

class ArticleController extends Controller
{
    public function __construct(
        private readonly ArticleFilterService $filterService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $articles = $this->filterService->apply($request);

        return ArticleResource::collection($articles)
            ->response()
            ->setStatusCode(200);
    }
}
