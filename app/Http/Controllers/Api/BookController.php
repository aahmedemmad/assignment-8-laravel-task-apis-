<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    /**
     * GET /api/books
     * List books with pagination (default 10 per page).
     *
     * Bonus filters:
     *   ?search=laravel        search books by title (partial match)
     *   ?category_id=1         filter books by category
     *   ?per_page=15           page size (1-100)
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search'      => 'nullable|string|max:255',
            'category_id' => 'nullable|integer|exists:categories,id',
            'per_page'    => 'nullable|integer|min:1|max:100',
        ]);

        $books = Book::with('category')
            ->when($validated['search'] ?? null, function ($query, $search) {
                // Escape LIKE wildcards (%, _, \) so a search term can
                // never act as a pattern — it is always a literal string.
                // The query itself is parameter-bound by Eloquent, so
                // there is no SQL injection here.
                $escaped = addcslashes($search, '%_\\');
                $query->where('title', 'like', "%{$escaped}%");
            })
            ->when($validated['category_id'] ?? null, function ($query, $categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->latest()
            ->paginate($validated['per_page'] ?? 10);

        return response()->json([
            'success' => true,
            'message' => 'Books retrieved successfully.',
            'data'    => $books,
        ]);
    }

    /**
     * POST /api/books
     * Create a new book.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'author'      => 'required|string|max:255',
            'price'       => 'required|numeric|min:0|max:99999999.99',
            'category_id' => 'required|integer|exists:categories,id',
        ]);

        $book = Book::create($validated);
        $book->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Book created successfully.',
            'data'    => $book,
        ], 201);
    }

    /**
     * GET /api/books/{id}
     * Show one book with its category.
     */
    public function show(Book $book): JsonResponse
    {
        $book->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Book retrieved successfully.',
            'data'    => $book,
        ]);
    }

    /**
     * PUT /api/books/{id}  (also PATCH)
     * Update a book.
     *
     * BUG FIX: the old version required every field, so a PATCH with
     * only one field (e.g. just the price) failed with 422. Fields
     * are now `sometimes` — PUT still sends them all, PATCH may send
     * only the fields being changed.
     */
    public function update(Request $request, Book $book): JsonResponse
    {
        $validated = $request->validate([
            'title'       => 'sometimes|required|string|max:255',
            'author'      => 'sometimes|required|string|max:255',
            'price'       => 'sometimes|required|numeric|min:0|max:99999999.99',
            'category_id' => 'sometimes|required|integer|exists:categories,id',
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

        $book->update($validated);
        $book->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Book updated successfully.',
            'data'    => $book,
        ]);
    }

    /**
     * DELETE /api/books/{id}
     * Delete a book.
     */
    public function destroy(Book $book): JsonResponse
    {
        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Book deleted successfully.',
            'data'    => null,
        ]);
    }
}
