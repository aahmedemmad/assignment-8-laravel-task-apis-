<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * GET /api/categories
     * List categories (with their books), paginated like books.
     *
     * AUDIT FIX: the list used to be unbounded (->get() with all
     * books eager-loaded). It is now paginated, 10 per page by
     * default (?per_page= / ?page=), same shape as the books list.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $categories = Category::with('books')
            ->latest()
            ->paginate($validated['per_page'] ?? 10);

        return response()->json([
            'success' => true,
            'message' => 'Categories retrieved successfully.',
            'data'    => $categories,
        ]);
    }

    /**
     * POST /api/categories
     * Create a new category.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string',
        ]);

        $category = Category::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Category created successfully.',
            'data'    => $category,
        ], 201);
    }

    /**
     * GET /api/categories/{id}
     * Show one category with its books.
     */
    public function show(Category $category): JsonResponse
    {
        $category->load('books');

        return response()->json([
            'success' => true,
            'message' => 'Category retrieved successfully.',
            'data'    => $category,
        ]);
    }

    /**
     * PUT /api/categories/{id}  (also PATCH)
     * Update a category.
     *
     * BUG FIX: same as books — fields are now `sometimes`, so a PATCH
     * with only one field no longer fails with 422.
     */
    public function update(Request $request, Category $category): JsonResponse
    {
        $validated = $request->validate([
            'name'        => [
                'sometimes', 'required', 'string', 'max:255',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'description' => 'nullable|string',
        ]);

        // AUDIT FIX: an empty PATCH body used to return 200
        // "updated successfully" while changing nothing.
        if (empty($validated)) {
            return response()->json([
                'success' => false,
                'message' => 'No fields provided to update.',
                'data'    => null,
            ], 422);
        }

        $category->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Category updated successfully.',
            'data'    => $category,
        ]);
    }

    /**
     * DELETE /api/categories/{id}
     * Delete a category (its books are deleted by the FK cascade).
     */
    public function destroy(Category $category): JsonResponse
    {
        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Category deleted successfully.',
            'data'    => null,
        ]);
    }
}
