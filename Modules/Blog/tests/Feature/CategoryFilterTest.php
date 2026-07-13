<?php

namespace Modules\Blog\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Blog\Models\Article;
use Modules\Blog\Models\Category;
use Modules\Blog\Models\Tag;
use Tests\TestCase;

class CategoryFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_baseline_pagination(): void
    {
        Category::factory()->count(20)->create();

        $response = $this->getJson('/api/v1/blog/categories');

        $response->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug', 'articles_count', 'created_at', 'updated_at']],
                'links',
                'meta',
            ]);
    }

    public function test_custom_per_page(): void
    {
        Category::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/blog/categories?per_page=3');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_filter_by_name_exact(): void
    {
        Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);
        Category::factory()->create(['name' => 'Health', 'slug' => 'health']);
        Category::factory()->create(['name' => 'Tech Updates', 'slug' => 'tech-updates']);

        $response = $this->getJson('/api/v1/blog/categories?filter[name][eq]=Technology');

        $response->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertEquals('Technology', $response->json('data.0.name'));
    }

    public function test_filter_by_name_like(): void
    {
        Category::factory()->create(['name' => 'Technology']);
        Category::factory()->create(['name' => 'Health']);
        Category::factory()->create(['name' => 'Techniques']);

        $response = $this->getJson('/api/v1/blog/categories?filter[name][like]=Techn');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_filter_by_slug_exact(): void
    {
        Category::factory()->create(['slug' => 'tech']);
        Category::factory()->create(['slug' => 'health']);

        $response = $this->getJson('/api/v1/blog/categories?filter[slug][eq]=tech');

        $response->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertEquals('tech', $response->json('data.0.slug'));
    }

    public function test_sort_by_name_ascending(): void
    {
        Category::factory()->create(['name' => 'Zebra']);
        Category::factory()->create(['name' => 'Apple']);
        Category::factory()->create(['name' => 'Mango']);

        $response = $this->getJson('/api/v1/blog/categories?sort=name&per_page=3');

        $response->assertOk();

        $data = $response->json('data');
        $this->assertEquals('Apple', $data[0]['name']);
        $this->assertEquals('Mango', $data[1]['name']);
        $this->assertEquals('Zebra', $data[2]['name']);
    }

    public function test_sort_by_name_descending(): void
    {
        Category::factory()->create(['name' => 'Zebra']);
        Category::factory()->create(['name' => 'Apple']);
        Category::factory()->create(['name' => 'Mango']);

        $response = $this->getJson('/api/v1/blog/categories?sort=-name&per_page=3');

        $response->assertOk();

        $data = $response->json('data');
        $this->assertEquals('Zebra', $data[0]['name']);
        $this->assertEquals('Mango', $data[1]['name']);
        $this->assertEquals('Apple', $data[2]['name']);
    }

    public function test_articles_count_is_accurate(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        Article::factory()->count(3)->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/v1/blog/categories?per_page=1');

        $response->assertOk();

        $this->assertEquals(3, $response->json('data.0.articles_count'));
    }

    public function test_filter_in_operator(): void
    {
        Category::factory()->create(['slug' => 'tech']);
        Category::factory()->create(['slug' => 'health']);
        Category::factory()->create(['slug' => 'science']);

        $response = $this->getJson('/api/v1/blog/categories?filter[slug][in]=tech,health&per_page=5');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
