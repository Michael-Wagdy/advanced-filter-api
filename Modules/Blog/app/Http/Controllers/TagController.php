<?php

namespace Modules\Blog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Blog\Http\Resources\TagResource;
use Modules\Blog\Services\TagFilterService;

class TagController extends Controller
{
    public function __construct(
        private readonly TagFilterService $filterService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tags = $this->filterService->apply($request);

        return TagResource::collection($tags)
            ->response()
            ->setStatusCode(200);
    }
}
