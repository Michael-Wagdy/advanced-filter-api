<?php

namespace Modules\Blog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Blog\Http\Resources\CategoryResource;
use Modules\Blog\Services\CategoryFilterService;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryFilterService $filterService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $categories = $this->filterService->apply($request);

        return CategoryResource::collection($categories)
            ->response()
            ->setStatusCode(200);
    }
}
