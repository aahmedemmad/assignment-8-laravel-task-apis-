<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LibraryApiTest extends TestCase
{
    use RefreshDatabase;

    private function authUser(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_register_returns_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Ahmed Ali',
            'email' => 'ahmed@example.com',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer');
        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_login_returns_token_and_wrong_password_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'ahmed@example.com',
            'password' => 'password123',
        ]);

        // Failed login is 401 (authentication failure), not 422.
        $this->postJson('/api/login', [
            'email' => 'ahmed@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized()->assertJsonPath('success', false);

        $this->postJson('/api/login', [
            'email' => 'ahmed@example.com',
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('success', true);
    }

    public function test_unauthenticated_requests_are_json_401(): void
    {
        // No Accept header either — the API must still answer JSON.
        $this->get('/api/books')->assertUnauthorized()->assertJson([
            'message' => 'Unauthenticated.',
        ]);
        $this->get('/api/categories')->assertUnauthorized();
    }

    public function test_profile_and_logout(): void
    {
        $user = $this->authUser();

        $this->getJson('/api/user')->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->postJson('/api/logout')->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_categories_crud(): void
    {
        $this->authUser();

        $create = $this->postJson('/api/categories', [
            'name' => 'Programming',
            'description' => 'Programming books.',
        ])->assertCreated();
        $id = $create->json('data.id');

        $this->getJson('/api/categories')->assertOk();
        $this->getJson("/api/categories/{$id}")->assertOk()
            ->assertJsonPath('data.name', 'Programming');

        // PATCH with a single field must work (was a 422 bug).
        $this->patchJson("/api/categories/{$id}", [
            'description' => 'Updated description.',
        ])->assertOk()->assertJsonPath('data.description', 'Updated description.');

        // Duplicate name is rejected.
        $this->postJson('/api/categories', ['name' => 'Programming'])
            ->assertUnprocessable();

        $this->deleteJson("/api/categories/{$id}")->assertOk();
        $this->getJson("/api/categories/{$id}")->assertNotFound();
    }

    public function test_books_crud_search_pagination_and_filter(): void
    {
        $this->authUser();
        $category = Category::factory()->create(['name' => 'Programming']);
        Book::factory()->create([
            'title' => 'Laravel Up & Running', 'category_id' => $category->id,
        ]);
        Book::factory()->create([
            'title' => 'Clean Code', 'category_id' => $category->id,
        ]);

        // Pagination.
        $list = $this->getJson('/api/books?per_page=1&page=1')->assertOk();
        $list->assertJsonPath('data.per_page', 1)
            ->assertJsonPath('data.total', 2);

        // Search by title.
        $this->getJson('/api/books?search=Laravel')->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.title', 'Laravel Up & Running');

        // A "%" in the search term is a literal character, not a wildcard.
        $this->getJson('/api/books?search=%')->assertOk()
            ->assertJsonPath('data.total', 0);

        // Filter by category.
        $this->getJson("/api/books?category_id={$category->id}")->assertOk()
            ->assertJsonPath('data.total', 2);

        // Create / show / PATCH / delete.
        $create = $this->postJson('/api/books', [
            'title' => 'Dune',
            'author' => 'Frank Herbert',
            'price' => 24.99,
            'category_id' => $category->id,
        ])->assertCreated();
        $id = $create->json('data.id');

        $this->getJson("/api/books/{$id}")->assertOk()
            ->assertJsonPath('data.category.name', 'Programming');

        $this->patchJson("/api/books/{$id}", ['price' => 19.99])
            ->assertOk()->assertJsonPath('data.price', '19.99');

        // Validation: bad category, negative price, missing title.
        $this->postJson('/api/books', [
            'author' => 'X', 'price' => -5, 'category_id' => 9999,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'price', 'category_id']);

        $this->deleteJson("/api/books/{$id}")->assertOk();
        $this->getJson("/api/books/{$id}")->assertNotFound();
    }

    public function test_missing_book_is_json_404(): void
    {
        $this->authUser();
        $this->getJson('/api/books/99999')->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_empty_patch_is_rejected_and_categories_are_paginated(): void
    {
        $this->authUser();
        $category = Category::factory()->create();

        // Empty PATCH body: 422, not a fake 200 "updated successfully".
        $this->patchJson("/api/categories/{$category->id}", [])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No fields provided to update.');

        $book = Book::factory()->create(['category_id' => $category->id]);
        $this->patchJson("/api/books/{$book->id}", [])
            ->assertUnprocessable();

        // Categories list is paginated like books.
        $this->getJson('/api/categories?per_page=1')->assertOk()
            ->assertJsonPath('data.per_page', 1)
            ->assertJsonPath('data.total', 1);
    }

    public function test_wrong_method_and_validation_errors_are_json(): void
    {
        $this->authUser();

        // PUT on the collection URL: 405 JSON, not an HTML page.
        $this->putJson('/api/categories', ['name' => 'X'])
            ->assertStatus(405)
            ->assertJsonPath('success', false);

        // Validation errors use the same envelope as everything else.
        $this->postJson('/api/books', ['author' => 'X'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message', 'errors']);
    }
}
