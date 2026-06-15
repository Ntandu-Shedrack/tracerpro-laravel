<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * Display a listing of categories for the given project.
     */
    public function index(Request $request, Project $project): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Category::class, $project]);

        $categories = $project->categories()
            ->withCount('assets')
            ->when($request->query('search'), function ($query, string $search): void {
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy($request->query('sort', 'created_at'), $request->query('direction', 'desc'))
            ->get();

        return CategoryResource::collection($categories);
    }

    /**
     * Store a newly created category.
     */
    public function store(StoreCategoryRequest $request, Project $project): JsonResponse
    {
        $this->authorize('create', [Category::class, $project]);

        $category = $project->categories()->create($request->validated());

        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified category.
     */
    public function show(Project $project, Category $category): CategoryResource
    {
        $this->authorize('view', $category);

        $category->loadCount('assets');

        return new CategoryResource($category);
    }

    /**
     * Update the specified category.
     */
    public function update(UpdateCategoryRequest $request, Project $project, Category $category): CategoryResource
    {
        $this->authorize('update', $category);

        $category->update($request->validated());

        return new CategoryResource($category);
    }

    /**
     * Delete the specified category.
     */
    public function destroy(Project $project, Category $category): JsonResponse
    {
        $this->authorize('delete', $category);

        $category->delete();

        return response()->json(null, 204);
    }
}
